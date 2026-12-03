<?php

return [
    'preview' => [
        'noindex' => (bool) env('OBRAVA_NOINDEX', true),
        'company_registration_enabled' => (bool) env('COMPANY_REGISTRATION_ENABLED', false),
        'webhooks_enabled' => (bool) env('OBRAVA_WEBHOOKS_ENABLED', false),
    ],
    'ai' => [
        'enabled' => (bool) env('OBRAVA_AI_ENABLED', false),
        'provider' => (string) env('OBRAVA_AI_PROVIDER', 'minimax'),
        'fallback' => (bool) env('OBRAVA_AI_FALLBACK', true),
        'timeout_seconds' => (int) env('OBRAVA_AI_TIMEOUT', 45),
        'max_lines' => (int) env('OBRAVA_AI_MAX_LINES', 120),
        'chat_history' => (int) env('OBRAVA_AI_CHAT_HISTORY', 16),
        'public_chat' => [
            'enabled' => (bool) env('OBRAVA_PUBLIC_CHAT_ENABLED', true),
            'history' => (int) env('OBRAVA_PUBLIC_CHAT_HISTORY', 12),
            'max_messages_per_minute' => (int) env('OBRAVA_PUBLIC_CHAT_RATE', 20),
            'max_quotes_per_minute' => (int) env('OBRAVA_PUBLIC_QUOTE_RATE', 6),
            'draft_ttl_minutes' => (int) env('OBRAVA_PUBLIC_QUOTE_TTL', 60),
        ],
        'minimax' => [
            'base_url' => (string) env('MINIMAX_BASE_URL', 'https://api.minimax.io/v1'),
            'api_key' => env('MINIMAX_API_KEY'),
            'model' => (string) env('MINIMAX_MODEL', 'MiniMax-M3.1-Flash'),
            'reasoning_effort' => (string) env('MINIMAX_REASONING_EFFORT', 'low'),
            'max_tokens' => (int) env('MINIMAX_MAX_TOKENS', 8192),
        ],
    ],
    'attachments' => [
        'max_size_kb' => 5120,
        'max_rows' => 200,
        'allowed_extensions' => ['xlsx', 'csv', 'pdf'],
        'pdf_text_binary' => (string) env('PDFTOTEXT_BINARY', 'pdftotext'),
    ],
    'commercial' => [
        'parameters_path' => (string) env(
            'OBRAVA_COMMERCIAL_PARAMETERS',
            resource_path('data/parametros-motor/obrava-tec02-parametros-motor-rev1.2.json')
        ),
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
