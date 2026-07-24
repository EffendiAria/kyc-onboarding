<?php

namespace App\Modules\ESignature;

use App\Modules\ESignature\Contracts\SignClient;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Stands in for the real Singpass Sign V3 API (POST /sign-requests) until
 * this app has its own Sign registration (client_id + EC signing key +
 * hosted JWKS). Unlike a "does nothing" stub, this one round-trips for
 * real: it stores the submitted PDF and hands back a signing_url that
 * points at our own simulated Singpass Sign portal
 * (SignSimulatorController), so the full submit -> sign -> webhook chain
 * can be exercised end-to-end, not just asserted.
 *
 * What's NOT simulated: the actual cryptographic signing. The "signed"
 * document returned is byte-identical to the submitted one — this proves
 * the workflow/webhook/filing mechanism, not PAdES signature embedding.
 */
class StubSignClient implements SignClient
{
    public function submit(string $pdfContents, string $docName, array $signLocation, string $redirectUri): array
    {
        $requestId = 'stub-sign-'.Str::uuid();

        Storage::put("sign-simulator/{$requestId}.pdf", $pdfContents);
        Storage::put("sign-simulator/{$requestId}.meta.json", json_encode([
            'doc_name' => $docName,
            'redirect_uri' => $redirectUri,
        ]));

        return [
            'request_id' => $requestId,
            'signing_url' => route('internal.sign-simulator.show', $requestId),
        ];
    }
}
