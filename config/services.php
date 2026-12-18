<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI'),
    ],

    'doku' => [
        'base_url' => env('DOKU_BASE_URL', 'https://api-sandbox.doku.com'),
        'client_id' => env('DOKU_CLIENT_ID'),
        'client_secret' => env('DOKU_CLIENT_SECRET'),
        'private_key' => env('DOKU_PRIVATE_KEY_PATH'),
        'private_key_passphrase' => env('DOKU_PRIVATE_KEY_PASSPHRASE'),
        'payment_expiry_minutes' => (int) env('DOKU_PAYMENT_EXPIRY_MINUTES', 60),
        'virtual_account' => [
            'bca' => ['partner_service_id' => env('DOKU_VA_BCA_PARTNER_SERVICE_ID')],
            'bri' => ['partner_service_id' => env('DOKU_VA_BRI_PARTNER_SERVICE_ID')],
            'mandiri' => ['partner_service_id' => env('DOKU_VA_MANDIRI_PARTNER_SERVICE_ID')],
            'bni' => ['partner_service_id' => env('DOKU_VA_BNI_PARTNER_SERVICE_ID')],
        ],
        'qris' => [
            'merchant_id' => env('DOKU_QRIS_MERCHANT_ID'),
            'terminal_id' => env('DOKU_QRIS_TERMINAL_ID'),
            'postal_code' => env('DOKU_QRIS_POSTAL_CODE'),
        ],
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
