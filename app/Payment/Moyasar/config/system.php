<?php

return [
    [
        'key' => 'sales.payment_methods.moyasar',
        'name' => 'Moyasar (mada, Visa, Mastercard, Apple Pay, STC Pay)',
        'info' => 'Saudi payments through Moyasar. Paste the keys from your Moyasar dashboard (Settings → API Keys). Use pk_test_/sk_test_ keys to test and pk_live_/sk_live_ keys to go live. The method is hidden at checkout until both keys are set.',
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
                'name' => 'description',
                'title' => 'admin::app.configuration.index.sales.payment-methods.description',
                'type' => 'textarea',
                'depends' => 'active:1',
                'channel_based' => true,
                'locale_based' => true,
            ], [
                'name' => 'publishable_key',
                'title' => 'Publishable key (pk_test_… or pk_live_…)',
                'type' => 'text',
                'depends' => 'active:1',
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'secret_key',
                'title' => 'Secret key (sk_test_… or sk_live_…)',
                'type' => 'password',
                'depends' => 'active:1',
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'methods',
                'title' => 'Payment options shown to customers',
                'type' => 'multiselect',
                'depends' => 'active:1',
                'channel_based' => true,
                'locale_based' => false,
                'options' => [
                    ['title' => 'Cards: mada, Visa, Mastercard', 'value' => 'creditcard'],
                    ['title' => 'Apple Pay (needs your live domain verified in Moyasar)', 'value' => 'applepay'],
                    ['title' => 'STC Pay (live keys only)', 'value' => 'stcpay'],
                ],
            ], [
                'name' => 'sort',
                'title' => 'admin::app.configuration.index.sales.payment-methods.sort-order',
                'type' => 'number',
                'depends' => 'active:1',
                'validation' => 'required_if:active,1|integer|min:0',
                'channel_based' => true,
                'locale_based' => false,
            ],
        ],
    ],
];
