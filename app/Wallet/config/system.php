<?php

return [
    [
        'key' => 'sales.payment_methods.wallet',
        'name' => 'Wallet balance (store credit)',
        'info' => 'Customers can pay the whole order from the store credit you add on their customer page. It only shows at checkout when their balance covers the order.',
        'sort' => 0,
        'fields' => [
            [
                'name' => 'active',
                'title' => 'admin::app.configuration.index.sales.payment-methods.status',
                'type' => 'boolean',
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'title',
                'title' => 'admin::app.configuration.index.sales.payment-methods.title',
                'type' => 'text',
                'depends' => 'active:1',
                'validation' => 'required_if:active,1',
                'channel_based' => true,
                'locale_based' => true,
            ], [
                'name' => 'sort',
                'title' => 'admin::app.configuration.index.sales.payment-methods.sort-order',
                'type' => 'number',
                'depends' => 'active:1',
                'validation' => 'required_if:active,1|integer|min:0',
                'default' => 2,
                'channel_based' => true,
                'locale_based' => false,
            ],
        ],
    ],
];
