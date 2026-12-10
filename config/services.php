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

    // Translation services, tried in this order. Each is skipped when not configured.
    'deepl' => [
        // Free keys end in ":fx" and use api-free.deepl.com
        'api_key' => env('DEEPL_API_KEY'),
    ],

    'libretranslate' => [
        'url' => env('LIBRETRANSLATE_URL', 'https://libretranslate.com'),
        'api_key' => env('LIBRETRANSLATE_API_KEY'),
    ],

    'mymemory' => [
        // Optional contact email raises MyMemory's free limit from 5,000 to 50,000 chars/day
        'email' => env('MYMEMORY_EMAIL'),
    ],

];
