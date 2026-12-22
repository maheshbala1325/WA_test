<?php

return [
    'menu' => [
        'title' => 'Templates',
    ],

    'acl' => [
        'title' => 'WhatsApp Templates',
        'create' => 'Create & Submit Templates',
        'sync' => 'Sync Templates from Meta',
    ],

    'index' => [
        'title' => 'WhatsApp Templates',
        'sync-btn' => 'Sync from Meta',
        'new-template-btn' => '+ New Template',
        'search-placeholder' => 'Search templates by name or body...',
        'all-statuses' => 'All Statuses',
        'all-categories' => 'All Categories',
        'empty' => 'No templates synced yet. Click "Sync from Meta" or create a new template.',
        'no-matches' => 'No templates match your current filter.',

        'columns' => [
            'name' => 'Template Name',
            'category' => 'Category',
            'language' => 'Language',
            'status' => 'Status',
            'reject-reason' => 'Reject Reason',
            'header' => 'Header',
            'synced-at' => 'Last Synced',
            'body' => 'Body',
        ],

        'modal' => [
            'title' => 'Create Template & Submit Request to Meta',
            'ai-heading' => 'AI Template Writer',
            'ai-subtitle' => 'Describe what you want to send and AI will draft a Meta-compliant template.',
            'ai-prompt-placeholder' => 'e.g. Remind customers who visited 3 months ago for a follow-up checkup and offer 10% off...',
            'ai-goal-label' => 'Purpose',
            'ai-language-label' => 'Language',
            'ai-tone-label' => 'Tone',
            'ai-generate-btn' => 'Generate with AI',
            'name-label' => 'Template Name',
            'name-placeholder' => 'e.g. offer_update',
            'name-help' => 'Lowercase letters, numbers, and underscores only.',
            'language-label' => 'Language',
            'language-placeholder' => 'en_US',
            'category-label' => 'Category',
            'content-heading' => 'Content',
            'variable-type-label' => 'Type of Variable',
            'media-sample-label' => 'Media Sample / Header',
            'header-label' => 'Header Text',
            'header-placeholder' => 'Add a short header line...',
            'header-sample-label' => 'Header Variable Sample',
            'body-label' => 'Body Text',
            'body-placeholder' => 'Hello {{1}}, we have an update for you...',
            'footer-label' => 'Footer',
            'footer-placeholder' => 'Optional short footer (e.g. Reply STOP to opt out)',
            'buttons-heading' => 'Buttons',
            'buttons-help' => 'Optional · Up to 10 buttons (max 2 URL, 1 Phone, 1 Copy Code).',
            'add-button-label' => '+ Add button',
            'samples-label' => 'Variable Sample Values (Required by Meta)',
            'samples-help' => 'Meta requires realistic example values for template variables before approving.',
            'cancel-btn' => 'Cancel',
            'submit-btn' => 'Submit Request to Meta',
            'submit-success' => 'Template submitted to Meta successfully.',
            'sync-success' => 'Templates synced from Meta successfully.',
        ],

        'preview-modal' => [
            'title' => 'Template Preview',
            'reject-reason-label' => 'Rejection Reason',
            'reject-reason-missing' => 'Rejected by Meta. Click "Sync from Meta" to fetch the exact rejection reason.',
            'close-btn' => 'Close',
        ],
    ],
];
