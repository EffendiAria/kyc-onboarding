<?php

use App\Http\Controllers\Sign\SignRedirectController;
use App\Http\Controllers\Sign\SigningWebhookController;
use Illuminate\Support\Facades\Route;

// Hit by the applicant's browser (redirect) and by Singpass's own servers
// (webhook) — neither is a staff-authenticated request, so these sit
// outside routes/internal.php entirely. The webhook is also exempted from
// CSRF verification in bootstrap/app.php, since Singpass isn't a browser
// session we issued a token to.
Route::get('/sign/redirect', [SignRedirectController::class, 'show'])->name('sign.redirect');
Route::post('/webhooks/singpass-sign', [SigningWebhookController::class, 'handle'])->name('sign.webhook');
