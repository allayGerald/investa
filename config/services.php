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

    'dse' => [
        'stock_market_data_url' => env('DSE_STOCK_MARKET_DATA_URL'),
        'fetch_interval_minutes' => env('DSE_FETCH_INTERVAL_MINUTES', 60),
        'market_open_time' => env('DSE_MARKET_OPEN_TIME', '09:30'),
        'market_close_time' => env('DSE_MARKET_CLOSE_TIME', '16:10'),

        // Historical daily-report ingestion
        'reports_listing_url' => env('DSE_REPORTS_LISTING_URL', 'https://dse.co.tz/'),
        'report_timeout' => (int) env('DSE_REPORT_TIMEOUT', 60),
        'user_agent' => env('DSE_USER_AGENT', 'InvestaPortfolioTracker/1.0 (+https://dse.co.tz)'),
    ],

];
