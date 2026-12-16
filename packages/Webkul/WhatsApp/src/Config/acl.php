<?php

return [
    [
        'key' => 'whatsapp',
        'name' => 'whatsapp::app.acl.title',
        'route' => 'admin.whatsapp.index',
        'sort' => 4,
    ], [
        'key' => 'whatsapp.chat',
        'name' => 'whatsapp::app.acl.chat',
        'route' => ['admin.whatsapp.thread', 'admin.whatsapp.messages', 'admin.whatsapp.media', 'admin.leads.view'],
        'sort' => 1,
    ], [
        'key' => 'whatsapp.send',
        'name' => 'whatsapp::app.acl.send',
        'route' => 'admin.whatsapp.send',
        'sort' => 2,
    ], [
        'key' => 'whatsapp.settings',
        'name' => 'whatsapp::app.acl.settings',
        'route' => [
            'admin.whatsapp.settings.edit',
            'admin.whatsapp.settings.update',
            'admin.whatsapp.settings.test',
        ],
        'sort' => 3,
    ],
];
