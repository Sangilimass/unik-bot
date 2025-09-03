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

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],
    
    'apify' => [
        'token' => env('APIFY_TOKEN'),
        'dataset_id' => env('APIFY_DATASET_ID'),
        'actor_id' => env('APIFY_ACTOR_ID'),
        'polling_interval' => env('APIFY_POLLING_INTERVAL', 300),
    ],
    
    'telegram' => [
        'bot_token' => env('TELEGRAM_BOT_TOKEN'),
        'channel_id' => env('TELEGRAM_CHANNEL_ID'),
        'max_retries' => env('TELEGRAM_MAX_RETRIES', 3),
    ],
    
    'amazon' => [
        'affiliate_tag' => env('AFFILIATE_TAG', 'sangili428203-21'),
    ],

];