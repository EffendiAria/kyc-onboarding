<?php

namespace App\Modules\DataSource;

use App\Modules\DataSource\BizFile\BizFileParseException;
use App\Modules\DataSource\BizFile\DocumentRecogniser;
use App\Modules\DataSource\BizFile\FreshnessValidator;
use App\Modules\DataSource\BizFile\PdfTextExtractor;
use App\Modules\DataSource\BizFile\ProfileNormaliser;
use App\Modules\DataSource\BizFile\ProfileParser;
use App\Services\Documents\DocumentIngestionService;
use App\Workflow\Contracts\WorkflowModule;
use App\Workflow\ModuleActionResult;
use App\Workflow\ModuleManifest;
use App\Workflow\WorkflowContext;
use Illuminate\Http\UploadedFile;
use RuntimeException;

/**
 * Real ACRA BizFile PDF ingestion: PDF Reader -> Document Recogniser ->
 * Freshness Validator -> Profile Parser -> Normaliser -> company.profile,
 * per the ingestion design. Deterministic text parsing, not OCR/AI — see
 * PdfTextExtractor's class doc for why that's sufficient here.
 *
 * Known limitations, carried over honestly rather than hidden:
 *  - Parses ACRA's *current* standard template by label anchors, tested
 *    against one specimen (tests/Fixtures/Sample-BP.pdf). A layout ACRA
 *    hasn't changed in years, but not verified against every real filing
 *    shape (multiple share classes, corporate directors via exemption,
 *    charges present, no shareholders at all, etc.).
 *  - Corporate vs individual shareholder is inferred from the ID number's
 *    shape (NRIC/FIN pattern vs not), not an explicit flag the way MyInfo's
 *    Singpass claims provide one — see ProfileNormaliser::normaliseShareholder().
 *  - effective_interest is *computed* (shares ÷ total issued shares),
 *    not printed directly the way MyInfo's `allocation` claim is —
 *    wrong if a company has multiple share classes with different totals.
 *  - company_type, status, secondary business activity, and share capital
 *    are real fields BizFile provides that MyInfo's current mapping
 *    doesn't — they come back under ModuleActionResult's `extra` data but
 *    are not persisted, since company_profiles.data is intentionally kept
 *    identical in shape to what MyInfo produces.
 */
class BizFileUploadDataSource implements WorkflowModule
{
    public function __construct(
        private readonly PdfTextExtractor $extractor,
        private readonly DocumentRecogniser $recogniser,
        private readonly FreshnessValidator $freshness,
        private readonly ProfileParser $parser,
        private readonly ProfileNormaliser $normaliser,
        private readonly DocumentIngestionService $ingestion,
    ) {
    }

    public function manifest(): ModuleManifest
    {
        return new ModuleManifest(
            id: 'datasource-bizfile-upload',
            version: '2.0.0',
            publishes: ['company.acquisition_started'],
            writes: ['company.profile'],
            config: ['document_freshness'],
            label: 'Upload ACRA BizFile Business Profile',
            description: 'Extract and pre-fill your business details from an uploaded BizFile.',
        );
    }

    public function handle(string $action, WorkflowContext $context, array $stepConfig = []): ModuleActionResult
    {
        return match ($action) {
            'acquire' => $this->acquire($context, $stepConfig),
            default => throw new RuntimeException("datasource-bizfile-upload does not support action: {$action}"),
        };
    }

    private function acquire(WorkflowContext $context, array $stepConfig): ModuleActionResult
    {
        /** @var ?UploadedFile $file */
        $file = $stepConfig['_input']['uploaded_file'] ?? null;

        if (! $file) {
            throw new BizFileParseException('Please attach the ACRA BizFile Business Profile PDF.');
        }

        $extracted = $this->extractor->extract($file->getRealPath());
        $fullText = $extracted['full_text'];

        if (! $this->extractor->hasUsableText($fullText)) {
            throw new BizFileParseException(
                'This PDF has no readable text (it may be a scanned image). Please upload a digital copy from BizFile.'
            );
        }

        if (! $this->recogniser->recognise($fullText)) {
            throw new BizFileParseException(
                'This does not look like an ACRA Business Profile. Please upload the correct document.'
            );
        }

        $parsed = $this->parser->parse($fullText);

        $policy = config('workflows.document_freshness.acra_business_profile', []);
        $freshnessResult = $this->freshness->evaluate($parsed['document_date_raw'], $policy['max_age_days'] ?? null);

        if ($freshnessResult['status'] === 'unknown' && ($policy['require_date'] ?? false)) {
            throw new BizFileParseException(
                'The document date could not be read from this PDF, and this workflow requires a dated Business Profile.'
            );
        }

        if ($freshnessResult['status'] === 'stale') {
            $maxAge = $policy['max_age_days'];

            throw new BizFileParseException(
                "This Business Profile was generated on {$freshnessResult['document_date']->format('d M Y')}, ".
                "which is older than the {$maxAge}-day limit. Please upload a more recent Business Profile."
            );
        }

        $normalised = $this->normaliser->normalise($parsed);

        $document = $this->ingestion->ingest(
            $context->case,
            $file,
            'bizfile_business_profile',
            'ACRA BizFile Business Profile',
        );

        $context->set('company.profile', [
            'source' => 'bizfile',
            'source_document_id' => $document->document_id,
            'source_document_date' => $freshnessResult['document_date']?->toDateString(),
            'data' => $normalised['data'],
            'field_sources' => $normalised['field_sources'],
            'parties' => $normalised['parties'],
        ]);

        return ModuleActionResult::completed([
            'freshness' => $freshnessResult['status'],
            'extra' => $normalised['extra'],
        ]);
    }
}
