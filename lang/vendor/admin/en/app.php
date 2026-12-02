<?php

return [
    'users' => [
        'sessions' => ['powered-by-description' => 'HarbourEdge Store · HARBOUR EDGE Company'],
        'forget-password' => ['create' => ['powered-by-description' => 'HarbourEdge Store · HARBOUR EDGE Company']],
        'reset-password' => ['powered-by-description' => 'HarbourEdge Store · HARBOUR EDGE Company'],
    ],

    'components' => [
        'layouts' => [
            'powered-by' => ['description' => 'HarbourEdge Store · HARBOUR EDGE Company'],
        ],
    ],

    'configuration' => [
        'index' => [
            'sales' => [
                'payment-methods' => [
                    'mailing-address' => 'Bank details shown to customers (bank, account name, IBAN)',
                    'money-transfer'  => 'Bank Transfer',
                ],
            ],
        ],
    ],

    'harbouredge' => [
        'sku' => [
            'category' => 'Category (sets the SKU)',
            'choose'   => 'Choose a category…',
            'help'     => 'Choosing a category fills in the next free SKU, e.g. HE-FT-014, and puts the product in that category. You can still edit the SKU.',
        ],
    ],

    'footer' => [
        'copy-right' => 'HarbourEdge Store · HARBOUR EDGE Company',
    ],
];
