<?php

return [
    'evidence_scanner' => [
        // Mock hanya boleh local/testing. Produksi harus memilih clamav.
        'driver' => env('EVIDENCE_SCANNER_DRIVER', 'mock'),
        'binary' => env('EVIDENCE_SCANNER_BINARY', 'clamscan'),
    ],
    'shipping' => [
        'driver' => env('SHIPPING_DRIVER', 'mock'),
    ],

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

    // Publikasi sosial otomatis (Story 16.2, OQ-11): aktif hanya bila owner
    // memasang kredensial API resmi. Kosong = tautan campaign manual saja.
    'social_publisher' => [
        'token' => env('SOCIAL_PUBLISHER_TOKEN'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
