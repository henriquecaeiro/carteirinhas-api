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
    'brevo' => [
        'url' => env('BREVO_API_URL', 'https://api.brevo.com/v3'),
        'key' => env('BREVO_API_KEY'),
        'sender_email' => env('BREVO_SENDER_EMAIL'),
        'sender_name' => env('BREVO_SENDER_NAME', env('APP_NAME', 'Carteirinhas API')),
    ],

    'people_api' => [
        'base_url' => env('PEOPLE_API_URL'),
        'token' => env('PEOPLE_API_TOKEN'),
        'auth_system_id' => env('EXTERNAL_AUTH_SYSTEM_ID'),
        'allowed_profiles' => array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('EXTERNAL_AUTH_ALLOWED_PROFILES', 'Administrador'))
        ))),
    ],

    'notification_portal_url' => env('NOTIFICATION_PORTAL_URL', env('FRONTEND_URL')),
];
