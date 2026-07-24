<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Singpass Sign (V3) — a distinct product/registration from Singpass
    | Login and MyInfo Business, with its own client_id and its own signing
    | key. See https://docs.sign.singpass.gov.sg/ for the real API.
    |--------------------------------------------------------------------------
    |
    | redirect_uri here is the browser-facing return URL only (a UX hint —
    | per Singpass's own docs, its ?status= query param must NOT be trusted
    | to confirm signing). The webhook_secret_path key is where THIS app's
    | own signing key lives, used to authorize outgoing API calls; verifying
    | INCOMING webhook tokens requires Singpass's own JWKS, not this key.
    |
    */
    'client_id' => env('SINGPASS_SIGN_CLIENT_ID'),
    'redirect_uri' => env('SINGPASS_SIGN_REDIRECT_URI'),
    'signing_key_path' => env('SINGPASS_SIGN_SIGNING_KEY_PATH'),
    'signing_kid' => env('SINGPASS_SIGN_SIGNING_KID'),
    'base_url' => env('SINGPASS_SIGN_BASE_URL', 'https://staging.sign.singpass.gov.sg/api/v3'),
];
