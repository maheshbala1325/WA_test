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
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID') ?: getenv('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET') ?: getenv('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI') ?: getenv('GOOGLE_REDIRECT_URI') ?: 'https://laravel-crm-production-baa6.up.railway.app/admin/auth/google/callback',
    ],

    'auura' => [
        'base_url' => env('AUURA_API_BASE_URL') ?: getenv('AUURA_API_BASE_URL'),
        'environment' => env('AUURA_ENVIRONMENT') ?: getenv('AUURA_ENVIRONMENT') ?: 'dev',
        'hasura_endpoint' => env('AUURA_HASURA_ENDPOINT') ?: getenv('AUURA_HASURA_ENDPOINT'),
        'hasura_admin_secret' => env('AUURA_HASURA_ADMIN_SECRET') ?: getenv('AUURA_HASURA_ADMIN_SECRET'),
        'api_key' => env('AUURA_API_ACCESS_KEY') ?: getenv('AUURA_API_ACCESS_KEY'),
        'cf_access_client_id' => env('CF_ACCESS_CLIENT_ID') ?: getenv('CF_ACCESS_CLIENT_ID'),
        'cf_access_client_secret' => env('CF_ACCESS_CLIENT_SECRET') ?: getenv('CF_ACCESS_CLIENT_SECRET'),
    ],

];
