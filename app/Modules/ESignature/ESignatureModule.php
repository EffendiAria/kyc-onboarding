<?php

namespace App\Modules\ESignature;

use App\Modules\ESignature\Contracts\SignClient;
use App\Workflow\Contracts\WorkflowModule;
use App\Workflow\ModuleActionResult;
use App\Workflow\ModuleManifest;
use App\Workflow\WorkflowContext;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Submits an already-assembled document (from document-assembly, or any
 * other source that wrote engagement.appointment_letter_path) for signing
 * via Singpass Sign. This action never completes synchronously — see
 * ModuleActionResult::pending() — because signing genuinely happens later,
 * on the applicant's own Singpass app, with completion arriving via a
 * webhook handled by SigningWebhookController.
 */
class ESignatureModule implements WorkflowModule
{
    public function __construct(private readonly SignClient $signClient)
    {
    }

    public function manifest(): ModuleManifest
    {
        return new ModuleManifest(
            id: 'e-signature',
            version: '1.0.0',
            publishes: ['document.signed'],
            reads: ['engagement.appointment_letter_path', 'case.reference_number'],
            writes: ['engagement.signed_document_path'],
            config: ['singpass-sign'],
        );
    }

    public function handle(string $action, WorkflowContext $context, array $stepConfig = []): ModuleActionResult
    {
        return match ($action) {
            'sign_document' => $this->signDocument($context, $stepConfig),
            default => throw new RuntimeException("e-signature does not support action: {$action}"),
        };
    }

    private function signDocument(WorkflowContext $context, array $stepConfig): ModuleActionResult
    {
        $unsignedPath = $context->get('engagement.appointment_letter_path');

        if (! $unsignedPath) {
            throw new RuntimeException('No document available to sign — run document assembly first.');
        }

        $pdfContents = Storage::get($unsignedPath);
        $docName = $context->get('case.reference_number').'.pdf';
        $signLocation = $stepConfig['sign_location'] ?? ['x' => 50, 'y' => 700, 'page' => 1];
        $redirectUri = config('singpass-sign.redirect_uri') ?? route('sign.redirect');

        $result = $this->signClient->submit($pdfContents, $docName, $signLocation, $redirectUri);

        $context->case->signatureRequests()->create([
            'workflow' => $stepConfig['_workflow'],
            'step_id' => $stepConfig['id'],
            'provider' => 'singpass_sign',
            'request_id' => $result['request_id'],
            'unsigned_document_path' => $unsignedPath,
            'status' => 'pending',
        ]);

        return ModuleActionResult::pending([
            'request_id' => $result['request_id'],
            'signing_url' => $result['signing_url'],
        ]);
    }
}
