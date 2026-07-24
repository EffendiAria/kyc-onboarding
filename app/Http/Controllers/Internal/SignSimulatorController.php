<?php

namespace App\Http\Controllers\Internal;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * Stands in for Singpass's own hosted signing portal + the applicant's
 * Singpass app. In production, this entire controller doesn't exist — the
 * browser goes to Singpass's real signing_url, the applicant signs there,
 * and Singpass's servers POST the webhook. Here, a staff member plays that
 * role for demo/testing purposes, and the "confirm" action genuinely POSTs
 * to our own webhook endpoint (see SigningWebhookController) rather than
 * shortcutting straight to completing the workflow step.
 */
class SignSimulatorController extends Controller
{
    public function show(string $requestId): View
    {
        $meta = json_decode(Storage::get("sign-simulator/{$requestId}.meta.json"), true);

        return view('internal.sign-simulator', [
            'requestId' => $requestId,
            'docName' => $meta['doc_name'],
        ]);
    }

    public function confirm(string $requestId): RedirectResponse
    {
        $payload = [
            'request_type' => 'signed_doc_url',
            'signed_doc_url' => route('internal.sign-simulator.signed-doc', $requestId),
            'request_id' => $requestId,
            'signer_info' => [
                'signer_name' => 'Simulated Signer',
                'signer_partial_uinfin' => 'S'.substr($requestId, -4),
                'signed_at' => (int) round(microtime(true) * 1000),
            ],
            'iat' => now()->timestamp,
            'exp' => now()->addMinutes(2)->timestamp,
        ];

        $token = base64_encode(json_encode($payload));

        Http::asForm()->post(route('sign.webhook'), ['token' => $token]);

        return redirect()->route('sign.redirect', ['status' => 'success', 'request_id' => $requestId]);
    }

    public function signedDoc(string $requestId)
    {
        return Storage::download("sign-simulator/{$requestId}.pdf");
    }
}
