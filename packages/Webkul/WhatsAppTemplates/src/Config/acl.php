<?php

return [
    [
        'key' => 'whatsapp_templates',
        'name' => 'whatsapp_templates::app.acl.title',
        'route' => 'admin.whatsapp_templates.index',
        'sort' => 6,
    ], [
        'key' => 'whatsapp_templates.create',
        'name' => 'whatsapp_templates::app.acl.create',
        'route' => [
            'admin.whatsapp_templates.submit',
            'admin.whatsapp_templates.ai_generate',
            'admin.whatsapp_templates.ai_autocomplete',
            'admin.whatsapp_templates.upload_header_media',
        ],
        'sort' => 1,
    ], [
        'key' => 'whatsapp_templates.sync',
        'name' => 'whatsapp_templates::app.acl.sync',
        'route' => [
            'admin.whatsapp_templates.sync',
        ],
        'sort' => 2,
    ],
];
