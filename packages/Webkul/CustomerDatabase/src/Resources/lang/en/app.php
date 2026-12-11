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
        'add-btn' => '+ Add Customer',
        'edit-title' => 'Edit Customer',
        'create-title' => 'Add Customer',
        'save-btn' => 'Save Customer',
        'cancel-btn' => 'Cancel',
        'create-success' => 'Customer created successfully.',
        'update-success' => 'Customer updated successfully.',
        'delete-success' => 'Customer deleted successfully.',
        'mass-delete-success' => 'Selected customers deleted successfully.',

        'fields' => [
            'name' => 'Name',
            'mobile-number' => 'Mobile Number',
            'mobile-placeholder' => 'e.g. 919876543210',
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
            'edit' => 'Edit',
            'delete' => 'Delete',
        ],
    ],
];
