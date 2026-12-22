<?php

return [
    'menu' => [
        'title' => 'Customers',
    ],

    'acl' => [
        'title' => 'Customers',
        'create' => 'Create',
        'edit' => 'Edit',
        'delete' => 'Delete',
    ],

    'index' => [
        'title' => 'Customers',
        'tabs' => [
            'customers' => 'Customer List',
            'broadcast' => 'WhatsApp Broadcast',
        ],
        'add-btn' => '+ Add Customer',
        'import-btn' => 'Import Excel',
        'edit-title' => 'Edit Customer',
        'create-title' => 'Add Customer',
        'save-btn' => 'Save Customer',
        'cancel-btn' => 'Cancel',
        'create-success' => 'Customer created successfully.',
        'update-success' => 'Customer updated successfully.',
        'delete-success' => 'Customer deleted successfully.',
        'mass-delete-success' => 'Selected customers deleted successfully.',

        'import-modal' => [
            'title' => 'Import Customers (Excel / CSV)',
            'sample-title' => 'Sample File Format',
            'sample-help' => 'Mandatory columns: Name, Mobile Number (10 digits; leading 91 or 0 is auto-removed), Location, Address. Rows missing any mandatory field or having duplicate mobile numbers will be skipped.',
            'download-sample-btn' => 'Download Sample CSV',
            'file-label' => 'Choose Excel / CSV File',
            'file-help' => 'Supported formats: .xlsx, .xls, .csv (Max 20MB)',
            'processing' => 'Processing file, validating mandatory fields & duplicates, and importing customers...',
            'start-btn' => 'Start Upload',
            'uploading-btn' => 'Uploading...',
            'results-title' => 'Customer Import Results',
            'total-rows' => 'Total Rows',
            'imported-count' => 'Imported',
            'skipped-count' => 'Skipped',
            'skipped-heading' => 'Skipped Contacts',
            'done-btn' => 'Done & Close',
        ],

        'fields' => [
            'name' => 'Name',
            'mobile-number' => 'Mobile Number',
            'mobile-placeholder' => 'e.g. 9876543210',
            'location' => 'Location',
            'address' => 'Address',
            'last-visit' => 'Last Visit',
        ],

        'datagrid' => [
            'name' => 'Name',
            'mobile-number' => 'Mobile Number',
            'location' => 'Location',
            'address' => 'Address',
            'last-visit' => 'Last Visit',
            'customer-added' => 'Customer Added',
            'edit' => 'Edit',
            'delete' => 'Delete',
            'broadcast-message' => 'Broadcast Message',
        ],
    ],
];
