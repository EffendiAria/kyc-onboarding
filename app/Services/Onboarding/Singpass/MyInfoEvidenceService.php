<?php

namespace App\Services\Onboarding\Singpass;

use App\Models\MyInfoTransaction;
use App\Models\OnboardingCase;
use App\Services\Documents\DocumentIngestionService;

/**
 * The persistence boundary for a completed MyInfo exchange, kept separate
 * from MyInfoBusinessAuthenticator (OIDC/claims verification only) and
 * SourceSelectionController (HTTP orchestration only). Captures the raw
 * response as a documents artefact and the exchange's operational
 * metadata as a myinfo_transactions row, mirroring how BizFile's evidence
 * trail works (see App\Modules\DataSource\BizFileUploadDataSource).
 */
class MyInfoEvidenceService
{
    public function __construct(private readonly DocumentIngestionService $ingestion)
    {
    }

    /**
     * @param  array{id_token_claims: array, userinfo_claims: array, request_id: string}  $result
     */
    public function capture(OnboardingCase $case, array $result): MyInfoTransaction
    {
        $document = $this->ingestion->ingestContents(
            $case,
            json_encode([
                'id_token_claims' => $result['id_token_claims'],
                'userinfo_claims' => $result['userinfo_claims'],
            ], JSON_PRETTY_PRINT),
            'myinfo-response.json',
            'application/json',
            'myinfo_response',
            'myinfo',
        );

        return $case->myInfoTransactions()->create([
            'document_id' => $document->id,
            'request_id' => $result['request_id'],
            'requested_attributes' => array_filter(explode(' ', config('singpass.myinfo_business.scope', ''))),
            'status' => 'completed',
            'completed_at' => now(),
        ]);
    }
}
