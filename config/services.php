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

    'ai' => [
        'primary' => env('AI_PRIMARY_PROVIDER') ?: getenv('AI_PRIMARY_PROVIDER') ?: 'gemini',
        'fallback' => env('AI_FALLBACK_PROVIDER') ?: getenv('AI_FALLBACK_PROVIDER') ?: 'groq',
        'timeout' => (int) (env('AI_TIMEOUT') ?: getenv('AI_TIMEOUT') ?: 25),
        'gemini' => [
            'api_key' => env('GEMINI_API_KEY') ?: getenv('GEMINI_API_KEY'),
            'model' => env('GEMINI_MODEL') ?: getenv('GEMINI_MODEL') ?: 'gemini-3.5-flash-lite',
            'base_url' => env('GEMINI_BASE_URL') ?: getenv('GEMINI_BASE_URL') ?: 'https://generativelanguage.googleapis.com/v1beta',
        ],
        'groq' => [
            'api_key' => env('GROQ_API_KEY') ?: getenv('GROQ_API_KEY'),
            'model' => env('GROQ_MODEL') ?: getenv('GROQ_MODEL') ?: 'openai/gpt-oss-20b',
            'fast_model' => env('GROQ_FAST_MODEL') ?: getenv('GROQ_FAST_MODEL') ?: 'llama-3.1-8b-instant',
            'base_url' => env('GROQ_BASE_URL') ?: getenv('GROQ_BASE_URL') ?: 'https://api.groq.com/openai/v1',
        ],
    ],

];
