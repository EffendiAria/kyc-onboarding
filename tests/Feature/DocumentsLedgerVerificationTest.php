<?php

namespace Tests\Feature;

use App\Models\CompanyProfile;
use App\Models\Document;
use App\Models\OnboardingCase;
use App\Models\SignatureRequest;
use App\Models\User;
use App\Services\Documents\DocumentIngestionService;
use App\Services\Onboarding\Singpass\MyInfoEvidenceService;
use App\Workflow\WorkflowContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Throwaway end-to-end verification for the documents-ledger migration —
 * not meant to remain in the suite, just to exercise the new/changed code
 * paths (DocumentIngestionService, WorkflowContext, the internal viewer,
 * and every download route) against the full framework stack in a way a
 * browser session isn't available to do in this environment.
 */
class DocumentsLedgerVerificationTest extends TestCase
{
    use RefreshDatabase;

    private function makeCase(): OnboardingCase
    {
        return OnboardingCase::create([
            'reference_number' => 'REF-'.Str::random(8),
            'resume_token' => Str::random(32),
            'status' => 'under_review',
            'current_step' => 'documents',
        ]);
    }

    public function test_supporting_document_upload_flows_through_the_ledger(): void
    {
        $case = $this->makeCase();
        $ingestion = app(DocumentIngestionService::class);

        $file = UploadedFile::fake()->create('bizfile.pdf', 10, 'application/pdf');

        $supportingDocument = $ingestion->ingest($case, $file, 'bizfile_business_profile', 'ACRA BizFile Business Profile');

        $this->assertNotNull($supportingDocument->document_id);
        $this->assertNull($supportingDocument->file_path); // ledger-only now, per Phase 1 design
        $this->assertSame('bizfile.pdf', $supportingDocument->resolvedOriginalFilename());
        $this->assertTrue($supportingDocument->disk()->exists($supportingDocument->resolvedFilePath()));

        $document = Document::find($supportingDocument->document_id);
        $this->assertSame('supporting_document', $document->document_type);
        $this->assertSame('customer_upload', $document->source);
        $this->assertSame($case->id, $document->onboarding_case_id);

        $staff = User::factory()->create(['role' => 'staff']);

        $this->actingAs($staff)
            ->get(route('internal.documents.index', ['q' => 'bizfile.pdf']))
            ->assertOk()
            ->assertSee('bizfile.pdf');

        $this->actingAs($staff)
            ->get(route('internal.documents.download', $document))
            ->assertOk();

        $this->actingAs($staff)
            ->get(route('internal.cases.documents.download', [$case, $supportingDocument]))
            ->assertOk();
    }

    public function test_appointment_letter_generation_links_a_document_via_workflow_context(): void
    {
        $case = $this->makeCase();
        $ingestion = app(DocumentIngestionService::class);

        $document = $ingestion->ingestContents(
            $case,
            '%PDF-1.4 fake letter contents',
            $case->resume_token.'-appointment-letter-v3.pdf',
            'application/pdf',
            'appointment_letter',
            'system_generated',
            disk: config('filesystems.default'),
            pathPrefix: 'appointment-letters',
        );

        (new WorkflowContext($case))->set('engagement.appointment_letter_path', $document->file_path);

        $case->refresh();
        $this->assertSame($document->id, $case->appointmentLetter?->document_id);
        $this->assertSame($document->file_path, (new WorkflowContext($case))->get('engagement.appointment_letter_path'));

        $staff = User::factory()->create(['role' => 'staff']);

        $this->actingAs($staff)
            ->get(route('internal.cases.appointment-letter.download', $case))
            ->assertOk();
    }

    public function test_signing_webhook_links_a_document_and_downloads_work(): void
    {
        $case = $this->makeCase();

        Storage::put('appointment-letters/'.$case->resume_token.'-appointment-letter-v3.pdf', '%PDF-1.4 unsigned');
        Storage::put('sign-simulator/req-123.pdf', '%PDF-1.4 signed contents');

        $signatureRequest = SignatureRequest::create([
            'onboarding_case_id' => $case->id,
            'workflow' => 'corporate-onboarding',
            'step_id' => 'signature',
            'provider' => 'singpass_sign',
            'request_id' => 'req-123',
            'unsigned_document_path' => 'appointment-letters/'.$case->resume_token.'-appointment-letter-v3.pdf',
            'status' => 'pending',
        ]);

        $payload = base64_encode(json_encode([
            'request_id' => 'req-123',
            'signer_info' => ['signer_name' => 'Jane Tan', 'signer_partial_uinfin' => 'S***123A'],
        ]));

        $this->postJson(route('sign.webhook'), ['token' => $payload])->assertNoContent();

        $signatureRequest->refresh();
        $this->assertSame('signed', $signatureRequest->status);

        $signedDocument = $case->signedDocuments()->latest()->first();
        $this->assertNotNull($signedDocument->document_id);

        $document = Document::find($signedDocument->document_id);
        $this->assertSame('signed_appointment_letter', $document->document_type);
        $this->assertSame('esignature', $document->source);
        $this->assertSame('%PDF-1.4 signed contents', $document->disk()->get($document->file_path));

        $staff = User::factory()->create(['role' => 'staff']);

        $this->actingAs($staff)
            ->get(route('internal.cases.agreement.download', $case))
            ->assertOk();
    }

    public function test_bizfile_provenance_links_directly_to_a_document_without_the_legacy_string_prefix(): void
    {
        $case = $this->makeCase();
        $ingestion = app(DocumentIngestionService::class);

        $file = UploadedFile::fake()->create('bizfile.pdf', 10, 'application/pdf');
        $supportingDocument = $ingestion->ingest($case, $file, 'bizfile_business_profile', 'ACRA BizFile Business Profile');

        (new WorkflowContext($case))->set('company.profile', [
            'source' => 'bizfile',
            'source_document_id' => $supportingDocument->document_id,
            'source_document_date' => null,
            'data' => ['company_name' => 'Test Pte Ltd'],
            'field_sources' => [],
        ]);

        $profile = CompanyProfile::where('onboarding_case_id', $case->id)->first();

        $this->assertSame($supportingDocument->document_id, $profile->document_id);
        $this->assertSame($supportingDocument->document_id, $profile->sourceDocument->id);
        $this->assertNull($profile->source_document_id); // legacy string column no longer written
    }

    public function test_myinfo_evidence_capture_creates_a_transaction_and_shares_the_artefact_with_the_company_profile(): void
    {
        $case = $this->makeCase();

        $idTokenClaims = ['sub' => 'S1234567A', 'basic_profile' => ['name' => 'Test Pte Ltd']];
        $userinfoClaims = ['basic_profile' => ['registration_number' => '202312345A']];

        $result = [
            'id_token_claims' => $idTokenClaims,
            'userinfo_claims' => $userinfoClaims,
            'request_id' => 'state-abc123',
            'data' => ['company_name' => 'Test Pte Ltd', 'uen' => '202312345A'],
            'field_sources' => ['company_name' => 'myinfo_business', 'uen' => 'myinfo_business'],
            'parties' => [],
        ];

        $evidence = app(MyInfoEvidenceService::class)->capture($case, $result);

        $this->assertSame('completed', $evidence->status);
        $this->assertSame('state-abc123', $evidence->request_id);
        $this->assertNotNull($evidence->document_id);

        $document = Document::find($evidence->document_id);
        $this->assertSame('myinfo_response', $document->document_type);
        $this->assertSame('myinfo', $document->source);
        $stored = json_decode($document->disk()->get($document->file_path), true);
        $this->assertSame($idTokenClaims, $stored['id_token_claims']);
        $this->assertSame($userinfoClaims, $stored['userinfo_claims']);
        $this->assertArrayNotHasKey('token_response', $stored); // never persisted — carries access/refresh tokens

        (new WorkflowContext($case))->set('company.profile', [
            'source' => 'myinfo',
            'source_document_id' => $evidence->document_id,
            'data' => $result['data'],
            'field_sources' => $result['field_sources'],
            'parties' => $result['parties'],
        ]);

        $profile = CompanyProfile::where('onboarding_case_id', $case->id)->first();

        $this->assertSame($evidence->document_id, $profile->document_id);
        $this->assertSame($evidence->document->id, $profile->sourceDocument->id);
    }
}
