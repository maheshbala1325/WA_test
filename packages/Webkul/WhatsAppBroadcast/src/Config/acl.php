<?php

return [
    [
        'key' => 'whatsapp_broadcast',
        'name' => 'whatsapp_broadcast::app.acl.title',
        'route' => 'admin.whatsapp_broadcast.index',
        'sort' => 5,
    ], [
        'key' => 'whatsapp_broadcast.create',
        'name' => 'whatsapp_broadcast::app.acl.create',
        'route' => [
            'admin.whatsapp_broadcast.campaigns.store',
            'admin.whatsapp_broadcast.campaigns.prepare',
        ],
        'sort' => 1,
    ], [
        'key' => 'whatsapp_broadcast.templates',
        'name' => 'whatsapp_broadcast::app.acl.templates',
        'route' => [
            'admin.whatsapp_broadcast.templates.index',
            'admin.whatsapp_broadcast.templates.submit',
            'admin.whatsapp_broadcast.templates.sync',
        ],
        'sort' => 2,
    ], [
        'key' => 'whatsapp_broadcast.logs',
        'name' => 'whatsapp_broadcast::app.acl.logs',
        'route' => ['admin.whatsapp_broadcast.campaigns.logs'],
        'sort' => 3,
    ],
];
