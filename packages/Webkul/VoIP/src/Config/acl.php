<?php

return [
    [
        'key' => 'voip',
        'name' => 'voip::app.acl.title',
        'route' => 'admin.voip.calls.index',
        'sort' => 6,
    ],
    [
        'key' => 'voip.calls',
        'name' => 'voip::app.acl.calls',
        'route' => 'admin.voip.calls.index',
        'sort' => 1,
    ],
    [
        'key' => 'voip.settings',
        'name' => 'voip::app.acl.settings',
        'route' => 'admin.voip.settings.index',
        'sort' => 2,
    ],
];
