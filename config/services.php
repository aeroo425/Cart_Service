<?php

return [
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
    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // ── Microservices ─────────────────────────────────────────────
    'product_service' => [
        'url' => env('PRODUCT_SERVICE_URL', 'http://127.0.0.1:8001'),
    ],
    'inventory_service' => [
        'url' => env('INVENTORY_SERVICE_URL', 'http://127.0.0.1:8002'),
    ],
    'payment_service' => [
        'url' => env('PAYMENT_SERVICE_URL', 'http://127.0.0.1:8004'),
    ],
];
