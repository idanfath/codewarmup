<?php

return [
    /*
     * |--------------------------------------------------------------------------
     * | Third Party Services
     * |--------------------------------------------------------------------------
     * |
     * | This file is for storing the credentials for third party services such
     * | as Mailgun, Postmark, AWS and more. This file provides the de facto
     * | location for this type of information, allowing packages to have
     * | a conventional file to locate the various service credentials.
     * |
     */
    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],
    'resend' => [
        'key' => env('RESEND_API_KEY'),
        'domain' => env('RESEND_MAIL_DOMAIN'),
        'connect_timeout' => env('RESEND_CONNECT_TIMEOUT', 3),
        'timeout' => env('RESEND_TIMEOUT', 10),
        'allow_send' => env('RESEND_SENDMAIL', true),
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
    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URL'),
    ],
    // Self-hosted Piston sandbox for running user code (SRS 6.5, NF-01).
    // Never expose it publicly: its API has no auth.
    'piston' => [
        'url' => env('PISTON_URL', 'http://127.0.0.1:2000'),
        'run_timeout_ms' => (int) env('PISTON_RUN_TIMEOUT_MS', 3000),
        // The server's own cap (PISTON_RUN_TIMEOUT); judge limits are clamped to it.
        'max_run_timeout_ms' => (int) env('PISTON_MAX_RUN_TIMEOUT_MS', 10000),
        'compile_timeout_ms' => (int) env('PISTON_COMPILE_TIMEOUT_MS', 10000),
        'memory_limit_mb' => (int) env('PISTON_MEMORY_LIMIT_MB', 256),
        // Judge cap on stdout. The server's PISTON_OUTPUT_MAX_SIZE is higher (4 MB) for generator scripts.
        'output_limit_bytes' => (int) env('PISTON_OUTPUT_LIMIT_BYTES', 65536),
    ],
];
