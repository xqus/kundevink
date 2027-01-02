<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    // Production. The data processing agreement says that email is sent from the EU, so the address is not a setting.
    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => 'api.eu.mailgun.net',
        'scheme' => 'api',
    ],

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

    // Search terms from Google Search Console. The choice is hidden until both are set.
    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
    ],

    // One check per scheduled job, called when it went well. A job without an address is not watched.
    // Secret, because anyone who has an address can hide that the job stopped.
    'updown' => [
        'scheduler' => env('UPDOWN_SCHEDULER_URL'),
        'hits:process' => env('UPDOWN_HITS_URL'),
        'reports:send' => env('UPDOWN_REPORTS_URL'),
        'stats:maintain' => env('UPDOWN_STATS_URL'),
        'search:fetch' => env('UPDOWN_SEARCH_URL'),
        'geo:download' => env('UPDOWN_GEO_URL'),
        'invoices:send' => env('UPDOWN_INVOICES_URL'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
