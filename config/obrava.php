<?php

return [
    'preview' => [
        'noindex' => (bool) env('OBRAVA_NOINDEX', true),
        'company_registration_enabled' => (bool) env('COMPANY_REGISTRATION_ENABLED', false),
        'webhooks_enabled' => (bool) env('OBRAVA_WEBHOOKS_ENABLED', false),
    ],
    'ai' => [
        'enabled' => (bool) env('OBRAVA_AI_ENABLED', false),
        'driver' => env('OBRAVA_AI_DRIVER', 'deterministic'),
        'endpoint' => env('OBRAVA_AI_ENDPOINT'),
        'api_key' => env('OBRAVA_AI_API_KEY'),
        'model' => env('OBRAVA_AI_MODEL', 'gemini-2.5-flash'),
        'timeout_seconds' => (int) env('OBRAVA_AI_TIMEOUT', 15),
    ],
    'attachments' => [
        'max_size_kb' => 5120,
        'max_rows' => 200,
        'allowed_extensions' => ['xlsx', 'csv', 'pdf'],
    ],
    'webhooks' => [
        'secret' => env('OBRAVA_WEBHOOK_SECRET', ''),
        'tolerance_seconds' => 300,
    ],
    'whatsapp' => [
        'enabled' => (bool) env('OBRAVA_WHATSAPP_ENABLED', false),
        'endpoint' => env('OBRAVA_WHATSAPP_ENDPOINT'),
        'token' => env('OBRAVA_WHATSAPP_TOKEN'),
    ],
];
