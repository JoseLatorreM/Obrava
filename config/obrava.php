<?php

return [
    'preview' => [
        'noindex' => (bool) env('OBRAVA_NOINDEX', true),
        'company_registration_enabled' => (bool) env('COMPANY_REGISTRATION_ENABLED', false),
        'webhooks_enabled' => (bool) env('OBRAVA_WEBHOOKS_ENABLED', false),
    ],
    'seed' => [
        // Catálogo de prueba (proveedores y productos ficticios). En local se
        // siembra por defecto; en producción debe quedar apagado.
        'demo_catalog' => env('OBRAVA_SEED_DEMO_CATALOG'),
    ],
    'analytics' => [
        // Analítica propia (first-party): no depende de GTM ni de cookies de terceros.
        'enabled' => (bool) env('OBRAVA_ANALYTICS_ENABLED', true),
    ],
    'ai' => [
        'enabled' => (bool) env('OBRAVA_AI_ENABLED', false),
        'provider' => (string) env('OBRAVA_AI_PROVIDER', 'minimax'),
        'fallback' => (bool) env('OBRAVA_AI_FALLBACK', true),
        'timeout_seconds' => (int) env('OBRAVA_AI_TIMEOUT', 45),
        'max_lines' => (int) env('OBRAVA_AI_MAX_LINES', 120),
        'chat_history' => (int) env('OBRAVA_AI_CHAT_HISTORY', 16),
        'context_gap_hours' => (int) env('OBRAVA_AI_CONTEXT_GAP_HOURS', 8),
        'public_chat' => [
            'enabled' => (bool) env('OBRAVA_PUBLIC_CHAT_ENABLED', true),
            'history' => (int) env('OBRAVA_PUBLIC_CHAT_HISTORY', 12),
            'max_messages_per_minute' => (int) env('OBRAVA_PUBLIC_CHAT_RATE', 20),
            'max_quotes_per_minute' => (int) env('OBRAVA_PUBLIC_QUOTE_RATE', 6),
            'draft_ttl_minutes' => (int) env('OBRAVA_PUBLIC_QUOTE_TTL', 60),
        ],
        // Largo y temperatura por canal: la landing puede extenderse, WhatsApp no.
        'style' => [
            'web' => [
                'max_lines' => 4,
                'max_words' => 70,
                'temperature' => 0.40,
                'max_tokens' => 600,
            ],
            'whatsapp' => [
                'max_lines' => 3,
                'max_words' => 55,
                'temperature' => 0.35,
                'max_tokens' => 500,
            ],
            'portal' => [
                'max_lines' => 6,
                'max_words' => 110,
                'temperature' => 0.35,
                'max_tokens' => 900,
            ],
        ],
        'minimax' => [
            'base_url' => (string) env('MINIMAX_BASE_URL', 'https://api.minimax.io/v1'),
            'api_key' => env('MINIMAX_API_KEY'),
            'model' => (string) env('MINIMAX_MODEL', 'MiniMax-M3.1-Flash'),
            'reasoning_effort' => (string) env('MINIMAX_REASONING_EFFORT', 'low'),
            'max_tokens' => (int) env('MINIMAX_MAX_TOKENS', 8192),
        ],
    ],
    'taxonomy' => [
        // Áreas raíz con menos productos activos que este mínimo quedan
        // ocultas en home, footer y filtros del catálogo.
        'min_active_products_for_root' => (int) env('OBRAVA_TAXONOMY_ROOT_MIN_PRODUCTS', 50),
    ],
    'taxonomy_agent' => [
        // Agente interno de categorías: propone, nunca publica sin aprobación.
        'enabled' => (bool) env('OBRAVA_TAXONOMY_AGENT_ENABLED', true),
        'model' => env('OBRAVA_TAXONOMY_MODEL') ?: null,
        'ai_min_confidence' => (int) env('OBRAVA_TAXONOMY_AI_MIN_CONFIDENCE', 65),
        'max_per_run' => (int) env('OBRAVA_TAXONOMY_MAX_PER_RUN', 200),
        'candidates' => (int) env('OBRAVA_TAXONOMY_CANDIDATES', 10),
    ],
    'rfq_assistant' => [
        // Borradores de respuesta para RFQ: proponen, no emiten cotizaciones.
        'enabled' => (bool) env('OBRAVA_RFQ_ASSISTANT_ENABLED', true),
        'model' => env('OBRAVA_RFQ_MODEL') ?: null,
        'max_lines' => (int) env('OBRAVA_RFQ_ASSISTANT_MAX_LINES', 25),
        'candidates' => (int) env('OBRAVA_RFQ_ASSISTANT_CANDIDATES', 5),
    ],
    'attachments' => [
        'max_size_kb' => 5120,
        'max_rows' => 200,
        'allowed_extensions' => ['xlsx', 'csv', 'pdf'],
        'pdf_text_binary' => (string) env('PDFTOTEXT_BINARY', 'pdftotext'),
    ],
    'mail' => [
        // Correo transaccional (cotizaciones, seguimiento y avisos). Si hay una
        // API key de Resend se usa ese mailer aunque MAIL_MAILER sea "log".
        'transactional_mailer' => (string) env(
            'OBRAVA_MAIL_TRANSACTIONAL_MAILER',
            env('RESEND_API_KEY') ? 'resend' : env('MAIL_MAILER', 'log'),
        ),
        // Correo masivo: remitente propio para no mezclarlo con el transaccional.
        'campaign_from' => (string) env('OBRAVA_MAIL_CAMPAIGN_FROM', 'ventas@obrava.cl'),
        'campaign_from_name' => (string) env('OBRAVA_MAIL_CAMPAIGN_FROM_NAME', 'OBRAVA'),
        'daily_limit' => (int) env('OBRAVA_MAIL_DAILY_LIMIT', 90),
        'reserve' => (int) env('OBRAVA_MAIL_RESERVE', 10),
        'monthly_limit' => (int) env('OBRAVA_MAIL_MONTHLY_LIMIT', 2900),
        'plan_daily_limit' => (int) env('OBRAVA_MAIL_PLAN_DAILY', 100),
        'inbox' => [
            'host' => (string) env('MAIL_INBOX_HOST', 'mail.obrava.cl'),
            'imap_port' => (int) env('MAIL_INBOX_IMAP_PORT', 993),
            'username' => (string) env('MAIL_INBOX_USERNAME', 'ventas@obrava.cl'),
            'password' => (string) env('MAIL_INBOX_PASSWORD', ''),
            'folder' => (string) env('MAIL_INBOX_FOLDER', 'INBOX'),
            'days' => (int) env('MAIL_INBOX_DAYS', 7),
            'limit' => (int) env('MAIL_INBOX_LIMIT', 50),
        ],
        'rate_per_second' => (int) env('OBRAVA_MAIL_RATE', 8),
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
    'bravo_quotes' => [
        'expiry_days' => (int) env('OBRAVA_QUOTE_EXPIRY_DAYS', 30),
        'follow_up_days' => (int) env('OBRAVA_QUOTE_FOLLOW_UP_DAYS', 3),
        'second_follow_up_days' => (int) env('OBRAVA_QUOTE_SECOND_FOLLOW_UP_DAYS', 7),
        'close_days' => (int) env('OBRAVA_QUOTE_CLOSE_DAYS', 14),
        'max_prepares_per_hour' => (int) env('OBRAVA_QUOTE_MAX_PREPARES_PER_HOUR', 20),
        'max_sends_per_hour' => (int) env('OBRAVA_QUOTE_MAX_SENDS_PER_HOUR', 5),
        'executive' => [
            'name' => (string) env('OBRAVA_QUOTE_EXECUTIVE_NAME', 'Víctor'),
            'title' => (string) env('OBRAVA_QUOTE_EXECUTIVE_TITLE', 'CEO y Gerente General'),
            'email' => (string) env('OBRAVA_QUOTE_EXECUTIVE_EMAIL', 'victor@obrava.cl'),
        ],
    ],

    'whatsapp' => [
        'enabled' => (bool) env('OBRAVA_WHATSAPP_ENABLED', false),
        'registration_enabled' => (bool) env('OBRAVA_WHATSAPP_REGISTRATION', true),
        'openwa' => [
            'base_url' => (string) env('OPENWA_BASE_URL', 'https://openwa.nagotartech.com/api'),
            'api_key' => env('OPENWA_API_KEY'),
            'session_id' => env('OPENWA_SESSION_ID'),
            'webhook_secret' => env('OPENWA_WEBHOOK_SECRET'),
            'timeout_seconds' => (int) env('OPENWA_TIMEOUT', 25),
        ],
        'history' => (int) env('OBRAVA_WHATSAPP_HISTORY', 12),
        'max_reply_chars' => (int) env('OBRAVA_WHATSAPP_MAX_REPLY', 3500),
        'max_messages_per_minute' => (int) env('OBRAVA_WHATSAPP_RATE', 20),
        'max_messages_per_day' => (int) env('OBRAVA_WHATSAPP_DAILY_RATE', 300),
        // Fotos entrantes: se describen con visión y se buscan en el catálogo.
        'media' => [
            'enabled' => (bool) env('OBRAVA_WHATSAPP_MEDIA', true),
            'max_bytes' => (int) env('OBRAVA_WHATSAPP_MEDIA_MAX_BYTES', 10485760),
            'max_per_hour' => (int) env('OBRAVA_WHATSAPP_MEDIA_RATE', 6),
        ],
        'conversation_retention_days' => (int) env('OBRAVA_WHATSAPP_RETENTION', 90),
        'registration_ttl_hours' => (int) env('OBRAVA_WHATSAPP_REGISTRATION_TTL', 48),
    ],
];
