<?php

namespace App\Modules\ESignature\Contracts;

/**
 * The subset of Singpass Sign V3 this module needs:
 * POST /sign-requests (submit the unsigned PDF, get back a signing_url to
 * redirect the browser to). Completion is NOT part of this contract — it
 * arrives later via a webhook (see docs.sign.singpass.gov.sg), handled by
 * SigningWebhookController, not by polling this client.
 */
interface SignClient
{
    /**
     * @param  array{x: float, y: float, page: int}  $signLocation
     * @return array{request_id: string, signing_url: string}
     */
    public function submit(string $pdfContents, string $docName, array $signLocation, string $redirectUri): array;
}
