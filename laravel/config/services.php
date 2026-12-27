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

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // Long-lived access token of our own Instagram professional account.
    'instagram' => [
        'token' => env('INSTAGRAM_ACCESS_TOKEN', ''),
    ],

    // Single sign-on bridge with MbunieEduHub (identity master) and the
    // Django file sharing platform. All three apps share SSO_SHARED_SECRET.
    'sso' => [
        'secret' => env('SSO_SHARED_SECRET', ''),
        'admin_url' => env('SSO_ADMIN_URL', 'http://127.0.0.1:4301/admin/sso'),
        'files_url' => env('SSO_FILES_URL', 'http://localhost:4200/auth/sso'),
    ],

];
