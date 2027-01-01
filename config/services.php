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

    'mapillary' => [
        'token' => env('MAPILLARY_TOKEN'),
    ],

    'turnstile' => [
        'site_key' => env('TURNSTILE_SITE_KEY'),
        'secret_key' => env('TURNSTILE_SECRET_KEY'),
    ],

    'mobile_verification' => [
        'channel' => strtolower(trim((string) env('MOBILE_VERIFICATION_CHANNEL', 'email'))),
    ],

    'philsms' => [
        'enabled' => filter_var(env('PHILSMS_ENABLED', false), FILTER_VALIDATE_BOOL),
        'token' => env('PHILSMS_API_TOKEN'),
        'sender_id' => env('PHILSMS_SENDER_ID', 'PhilSMS'),
        'url' => env('PHILSMS_API_URL', 'https://app.philsms.com/api/v3/sms/send'),
        'timeout' => (int) env('PHILSMS_TIMEOUT_SECONDS', 10),
    ],

    'initial_celp_head_password' => env('INITIAL_CELP_HEAD_PASSWORD'),

    'ip_geolocation' => [
        'enabled' => (bool) env('IP_GEOLOCATION_ENABLED', true),
        'url' => env('IP_GEOLOCATION_URL', 'https://ipwho.is'),
        'connect_timeout' => (float) env('IP_GEOLOCATION_CONNECT_TIMEOUT', 0.5),
        'timeout' => (float) env('IP_GEOLOCATION_TIMEOUT', 1.2),
    ],

];
