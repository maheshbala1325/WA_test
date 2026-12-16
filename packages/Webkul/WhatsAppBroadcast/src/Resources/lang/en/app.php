<?php

return [
    'menu' => [
        'title' => 'WhatsApp Broadcast',
    ],

    'acl' => [
        'title' => 'WhatsApp Broadcast',
        'create' => 'Create Broadcast Campaign',
        'templates' => 'Manage Meta Templates',
        'logs' => 'View Broadcast Logs',
    ],

    'index' => [
        'title' => 'WhatsApp Broadcast (Meta Cloud API)',
        'templates-btn' => 'Templates',
        'new-campaign-btn' => '+ New Broadcast Campaign',
        'no-campaigns' => 'No broadcast campaigns yet.',

        'columns' => [
            'campaign-name' => 'CAMPAIGN NAME',
            'template-name' => 'META TEMPLATE NAME',
            'recipients' => 'RECIPIENTS',
            'sent' => 'SENT',
            'delivered' => 'DELIVERED',
            'read' => 'READ',
            'failed' => 'FAILED',
            'status' => 'STATUS',
            'actions' => 'ACTIONS',
        ],

        'templates-modal' => [
            'title' => 'WhatsApp Templates',
            'create-heading' => 'Create Template & Submit Request to Meta',
            'name-placeholder' => 'Template name (e.g. offer_update)',
            'language-placeholder' => 'en_US',
            'body-placeholder' => 'Template body text (use numbered placeholders if needed)...',
            'submit-btn' => 'Submit Request to Meta',
            'sync-help' => 'Manage approvals in Meta Business Manager, then sync approved templates here for sending.',
            'sync-btn' => 'Sync from Meta',
            'empty' => 'No templates synced yet.',
            'close-btn' => 'Close',
            'submit-success' => 'Template submitted to Meta successfully.',
            'sync-success' => 'Templates synced from Meta successfully.',
        ],

        'campaign-modal' => [
            'title' => 'New Broadcast Campaign',
            'campaign-name' => 'Campaign Name',
            'meta-template-name' => 'Meta Template Name',
            'meta-template-placeholder' => 'e.g. hello_world or promo_offer',
            'template-language' => 'Template Language',
            'send-all-customers' => 'Send to all customers in Customer Database',
            'paste-numbers' => 'Or paste mobile numbers (comma or newline separated)',
            'paste-placeholder' => '919876543210, 919876543211',
            'selected-recipients-info' => ':count recipient number(s) pre-filled from selected customers.',
            'skipped-recipients-info' => ':count selected customer(s) skipped due to missing mobile number.',
            'cancel-btn' => 'Cancel',
            'queue-btn' => 'Queue Broadcast',
            'queued-success' => 'Broadcast campaign queued successfully.',
        ],

        'logs-modal' => [
            'title' => 'Broadcast Logs',
            'empty' => 'No logs available for this campaign.',
        ],
    ],
];
