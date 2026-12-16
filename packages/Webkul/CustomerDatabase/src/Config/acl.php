<?php

return [
    [
        'key' => 'customer_database',
        'name' => 'customer_database::app.acl.title',
        'route' => 'admin.customer_database.index',
        'sort' => 6,
    ], [
        'key' => 'customer_database.create',
        'name' => 'customer_database::app.acl.create',
        'route' => [
            'admin.customer_database.store',
            'admin.customer_database.import',
            'admin.customer_database.download_sample',
        ],
        'sort' => 1,
    ], [
        'key' => 'customer_database.edit',
        'name' => 'customer_database::app.acl.edit',
        'route' => ['admin.customer_database.edit', 'admin.customer_database.update'],
        'sort' => 2,
    ], [
        'key' => 'customer_database.delete',
        'name' => 'customer_database::app.acl.delete',
        'route' => ['admin.customer_database.delete', 'admin.customer_database.mass_delete'],
        'sort' => 3,
    ],
];
