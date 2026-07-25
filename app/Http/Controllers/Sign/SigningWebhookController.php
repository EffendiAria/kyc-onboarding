<?php

namespace App\Http\Controllers\Sign;

use App\Http\Controllers\Controller;
use App\Models\SignatureRequest;
use App\Services\Documents\DocumentIngestionService;
use App\Workflow\WorkflowContext;
use App\Workflow\WorkflowEngine;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

/**
 * Receives Singpass Sign's success webhook — the actual, trustworthy
 * completion signal (unlike the browser redirect). Real payload shape:
 * POST { "token": "<ES256 JWT>" } where the decoded token carries
 * request_id, signed_doc_url (2-minute expiry), and signer_info.
 *
 * Simulation note: this decodes a base64 JSON payload rather than verifying
 * a real ES256 JWT against Singpass's JWKS — the decode-and-act logic below
 * is what stays the same once real verification is added; only the
 * "is this token authentic" step is stubbed.
 */
class SigningWebhookController extends Controller
{
    public function handle(Request $request, WorkflowEngine $engine, DocumentIngestionService $ingestion): Response
    {
        $request->validate(['token' => ['required', 'string']]);

        $payload = json_decode(base64_decode($request->input('token')), true);

        abort_unless(is_array($payload) && isset($payload['request_id']), 422, 'Malformed signing token');

        $signatureRequest = SignatureRequest::where('request_id', $payload['request_id'])->first();

        abort_unless($signatureRequest, 404, 'Unknown signature request');

        if ($signatureRequest->status === 'signed') {
            return response()->noContent(); // already processed — webhooks can be retried
        }

        $case = $signatureRequest->onboardingCase;

        // Real integration: fetch $payload['signed_doc_url'] immediately —
        // it expires in 2 minutes. Our stub already has the bytes locally.
        $signedContents = Storage::get("sign-simulator/{$payload['request_id']}.pdf");
        $filename = basename($signatureRequest->unsigned_document_path);

        $document = $ingestion->ingestContents(
            $case,
            $signedContents,
            $filename,
            'application/pdf',
            'signed_appointment_letter',
            'esignature',
            disk: 'agreement_library',
        );

        // storage_disk/file_path stay populated here too (NOT NULL columns,
        // not yet dropped — see documents migration Phase 1/2 note) but
        // reads should now go through $signedDocument->document.
        $signedDocument = $case->signedDocuments()->create([
            'signature_request_id' => $signatureRequest->id,
            'document_id' => $document->id,
            'document_type' => 'appointment_letter',
            'storage_disk' => $document->disk,
            'file_path' => $document->file_path,
            'signer_name' => $payload['signer_info']['signer_name'] ?? null,
            'signer_partial_uinfin' => $payload['signer_info']['signer_partial_uinfin'] ?? null,
            'signed_at' => now(),
        ]);

        $signatureRequest->update([
            'status' => 'signed',
            'signer_name' => $signedDocument->signer_name,
            'signer_partial_uinfin' => $signedDocument->signer_partial_uinfin,
            'signed_at' => $signedDocument->signed_at,
        ]);

        $engine->completeStep($case, $signatureRequest->workflow, $signatureRequest->step_id);

        return response()->noContent();
    }
}
