<?php

return [
    [
        'key' => 'sales.payment_methods.harbouredge_bank',
        'name' => 'Bank transfer: account customers pay to',
        'info' => 'Shown to customers who choose bank transfer, on the website and in the app, with a button to copy the IBAN.',
        'sort' => 8,
        'fields' => [
            [
                'name' => 'bank_name',
                'title' => 'Bank name',
                'type' => 'text',
                'channel_based' => true,
                'locale_based' => true,
            ], [
                'name' => 'account_name',
                'title' => 'Account holder name',
                'type' => 'text',
                'channel_based' => true,
                'locale_based' => true,
            ], [
                'name' => 'iban',
                'title' => 'IBAN',
                'type' => 'text',
                'info' => 'Saudi IBAN: SA followed by 22 digits. Spaces are fine.',
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'instructions',
                'title' => 'Extra note for customers (optional)',
                'type' => 'textarea',
                'channel_based' => true,
                'locale_based' => true,
            ],
        ],
    ],
];
