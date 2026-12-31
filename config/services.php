<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'whatsapp' => [
        'url' => env('WHATSAPP_BOT_URL', 'http://127.0.0.1:3001'),
        'webhook_token' => env('WHATSAPP_WEBHOOK_TOKEN'),
        'owner_number' => env('WHATSAPP_OWNER_NUMBER'),
        'timeout' => env('WHATSAPP_TIMEOUT', 12),
        'max_retries' => env('WHATSAPP_MAX_RETRIES', 3),
    ],

    'vercel_blob' => [
        'token' => env('BLOB_READ_WRITE_TOKEN'),
        'api_url' => env('VERCEL_BLOB_API_URL', 'https://vercel.com/api/blob'),
    ],

    'cron' => [
        'secret' => env('CRON_SECRET'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
