<?php

namespace App\Console\Commands;

use App\Models\AppointmentLetter;
use App\Models\CompanyProfile;
use App\Models\Document;
use App\Models\SignedDocument;
use App\Models\SupportingDocument;
use Illuminate\Console\Command;

/**
 * One-time migration of pre-ledger rows into the documents table (Phase 1
 * of the documents-ledger migration — see the plan for context). Idempotent:
 * Document::firstOrCreate keys on (onboarding_case_id, disk, file_path), so
 * rerunning after an interruption resolves to the same rows rather than
 * duplicating them.
 */
class BackfillDocumentsLedger extends Command
{
    protected $signature = 'documents:backfill';

    protected $description = 'Backfill the documents ledger from supporting_documents, signed_documents, appointment_letters, and BizFile-sourced company_profiles rows';

    public function handle(): int
    {
        $this->backfillSupportingDocuments();
        $this->backfillSignedDocuments();
        $this->backfillAppointmentLetters();
        $this->backfillCompanyProfiles();

        return self::SUCCESS;
    }

    private function backfillSupportingDocuments(): void
    {
        $created = 0;
        $linked = 0;
        $skipped = 0;

        SupportingDocument::whereNull('document_id')->each(function (SupportingDocument $row) use (&$created, &$linked, &$skipped) {
            if (! $row->file_path) {
                $skipped++;

                return;
            }

            [$document, $wasCreated] = $this->firstOrCreateDocument($row->onboarding_case_id, $row->disk ?? config('filesystems.default'), $row->file_path, [
                'document_type' => 'supporting_document',
                'source' => 'customer_upload',
                'original_filename' => $row->original_filename,
                'mime_type' => $row->mime_type,
                'size' => $row->size,
            ]);

            $row->update(['document_id' => $document->id]);

            $wasCreated ? $created++ : $linked++;
        });

        $this->info("supporting_documents: {$created} documents created, {$linked} already existed, {$skipped} skipped (no file_path)");
    }

    private function backfillSignedDocuments(): void
    {
        $created = 0;
        $linked = 0;
        $skipped = 0;

        SignedDocument::whereNull('document_id')->each(function (SignedDocument $row) use (&$created, &$linked, &$skipped) {
            if (! $row->file_path || ! $row->storage_disk) {
                $skipped++;

                return;
            }

            [$document, $wasCreated] = $this->firstOrCreateDocument($row->onboarding_case_id, $row->storage_disk, $row->file_path, [
                'document_type' => 'signed_appointment_letter',
                'source' => 'esignature',
            ]);

            $row->update(['document_id' => $document->id]);

            $wasCreated ? $created++ : $linked++;
        });

        $this->info("signed_documents: {$created} documents created, {$linked} already existed, {$skipped} skipped (no file_path/disk)");
    }

    private function backfillAppointmentLetters(): void
    {
        $created = 0;
        $linked = 0;
        $skipped = 0;

        AppointmentLetter::whereNull('document_id')->each(function (AppointmentLetter $row) use (&$created, &$linked, &$skipped) {
            if (! $row->file_path) {
                $skipped++;

                return;
            }

            [$document, $wasCreated] = $this->firstOrCreateDocument($row->onboarding_case_id, config('filesystems.default'), $row->file_path, [
                'document_type' => 'appointment_letter',
                'source' => 'system_generated',
            ]);

            $row->update(['document_id' => $document->id]);

            $wasCreated ? $created++ : $linked++;
        });

        $this->info("appointment_letters: {$created} documents created, {$linked} already existed, {$skipped} skipped (no file_path)");
    }

    private function backfillCompanyProfiles(): void
    {
        $linked = 0;
        $skipped = 0;

        CompanyProfile::query()
            ->whereNull('document_id')
            ->where('source', 'bizfile')
            ->whereNotNull('source_document_id')
            ->each(function (CompanyProfile $profile) use (&$linked, &$skipped) {
                if (! preg_match('/^DOC-(\d+)$/', $profile->source_document_id, $matches)) {
                    $skipped++;

                    return;
                }

                $supportingDocument = SupportingDocument::find((int) $matches[1]);

                if (! $supportingDocument?->document_id) {
                    $skipped++;

                    return;
                }

                $profile->update(['document_id' => $supportingDocument->document_id]);

                $linked++;
            });

        $this->info("company_profiles: {$linked} linked to a document, {$skipped} skipped (unparseable or not-yet-backfilled source)");
    }

    /**
     * @return array{0: Document, 1: bool} the document and whether it was just created
     */
    private function firstOrCreateDocument(int $onboardingCaseId, string $disk, string $filePath, array $attributes): array
    {
        $existing = Document::where('onboarding_case_id', $onboardingCaseId)
            ->where('disk', $disk)
            ->where('file_path', $filePath)
            ->first();

        if ($existing) {
            return [$existing, false];
        }

        $document = Document::create($attributes + [
            'onboarding_case_id' => $onboardingCaseId,
            'disk' => $disk,
            'file_path' => $filePath,
        ]);

        return [$document, true];
    }
}
