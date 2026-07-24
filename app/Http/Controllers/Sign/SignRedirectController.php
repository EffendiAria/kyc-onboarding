<?php

namespace App\Http\Controllers\Sign;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Where Singpass Sign redirects the browser after signing (or cancellation).
 * Deliberately does nothing beyond showing a status message — Singpass's own
 * docs are explicit that the ?status= query param here is a UX hint only,
 * not a trustworthy completion signal. The webhook (SigningWebhookController)
 * is what actually advances the workflow.
 */
class SignRedirectController extends Controller
{
    public function show(Request $request): View
    {
        $status = $request->query('status', 'unknown');

        return view('sign.redirect', ['status' => $status]);
    }
}
