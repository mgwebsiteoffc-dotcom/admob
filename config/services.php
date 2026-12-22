<?php

return [
    'meta' => [
        'graph_api_version' => env('META_GRAPH_API_VERSION'),
        'whatsapp_app_secret' => env('META_WHATSAPP_APP_SECRET'),
        'whatsapp_verify_token' => env('META_WHATSAPP_VERIFY_TOKEN'),
    ],
    'postmark' => ['token' => env('POSTMARK_TOKEN')],
    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'ap-south-1'),
    ],
    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],
];
