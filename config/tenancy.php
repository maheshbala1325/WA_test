<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Central Hostnames
    |--------------------------------------------------------------------------
    | Requests arriving on these hostnames run in central (landlord) mode
    | where the Super Admin portal (/super-admin) is accessible.
    */
    'central_domains' => array_values(array_unique(array_filter(array_merge(
        [
            '127.0.0.1',
            'localhost',
            parse_url((string) env('APP_URL', ''), PHP_URL_HOST),
        ],
        array_map('trim', explode(',', (string) env('CENTRAL_DOMAINS', '')))
    )))),

    /*
    |--------------------------------------------------------------------------
    | Tenant Database Naming
    |--------------------------------------------------------------------------
    */
    'database_prefix' => env('TENANT_DB_PREFIX', 'wa_test_tenant_'),

    /*
    |--------------------------------------------------------------------------
    | Available CRM Modules
    |--------------------------------------------------------------------------
    */
    'available_modules' => [
        'whatsapp' => 'WhatsApp Chat',
        'whatsapp_broadcast' => 'WhatsApp Broadcast',
        'customer_database' => 'Customers',
    ],
];
