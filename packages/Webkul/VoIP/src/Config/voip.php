<?php

return [
    'wss_server' => env('VOIP_WSS_SERVER', 'wss://pbx.yourdomain.com:8089/ws'),

    'sip_domain' => env('VOIP_SIP_DOMAIN', 'pbx.yourdomain.com'),

    'simulator_mode' => env('VOIP_SIMULATOR_MODE', true),

    'auto_record' => env('VOIP_AUTO_RECORD', true),

    'ring_timeout' => env('VOIP_RING_TIMEOUT', 30),
];
