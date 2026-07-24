<?php

return [
    /*
    |--------------------------------------------------------------------------
    | MyInfo Business (Corppass) FAPI 2.0 client config
    |--------------------------------------------------------------------------
    |
    | redirect_uri MUST exactly match a redirect URI registered with Singpass
    | NDI for this client_id, or the authorization request / callback will be
    | rejected. If the only currently-registered redirect URI is on a
    | different domain (e.g. login.gavelnet.ai, used by the WordPress
    | plugins), this app's callback will not work until either:
    |   (a) an additional redirect_uri for this app's own callback URL is
    |       registered with NDI against this client_id (or a new client_id
    |       is issued for this app), or
    |   (b) this app is served from the same registered domain.
    |
    */
    'myinfo_business' => [
        'client_id' => env('SINGPASS_MYINFO_BIZ_CLIENT_ID'),
        'redirect_uri' => env('SINGPASS_MYINFO_BIZ_REDIRECT_URI'),
        'scope' => env('SINGPASS_MYINFO_BIZ_SCOPE', 'openid myinfo-business'),
        'discovery_url' => env('SINGPASS_MYINFO_BIZ_DISCOVERY_URL'),
        'client_assertion_signing_key_path' => env('SINGPASS_MYINFO_BIZ_SIGNING_KEY_PATH'),
        'client_assertion_signing_kid' => env('SINGPASS_MYINFO_BIZ_SIGNING_KID'),
        'encryption_private_key_path' => env('SINGPASS_MYINFO_BIZ_ENCRYPTION_KEY_PATH'),
    ],
];
