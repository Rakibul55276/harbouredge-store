<?php

return [
    [
        'key' => 'customer.settings.harbouredge_otp',
        'name' => 'Verify new accounts with a one-time code',
        'info' => 'When on, customers must enter a 6-digit code sent to their mobile (or email) before their account is created, on the website and in the app. Keep it off until the SMS account below is ready.',
        'sort' => 7,
        'fields' => [
            [
                'name' => 'active',
                'title' => 'Require a code at registration',
                'type' => 'boolean',
                'channel_based' => false,
                'locale_based' => false,
            ], [
                'name' => 'channel',
                'title' => 'Send the code by',
                'type' => 'select',
                'default' => 'sms',
                'channel_based' => false,
                'locale_based' => false,
                'options' => [
                    ['title' => 'SMS to the mobile number', 'value' => 'sms'],
                    ['title' => 'Email (needs the store email/SMTP set up)', 'value' => 'email'],
                ],
            ], [
                'name' => 'provider',
                'title' => 'SMS provider',
                'type' => 'select',
                'default' => 'taqnyat',
                'channel_based' => false,
                'locale_based' => false,
                'options' => [
                    ['title' => 'Taqnyat (taqnyat.sa)', 'value' => 'taqnyat'],
                    ['title' => 'Unifonic', 'value' => 'unifonic'],
                    ['title' => 'Msegat', 'value' => 'msegat'],
                ],
            ], [
                'name' => 'sender',
                'title' => 'Approved sender name',
                'type' => 'text',
                'info' => 'Exactly as registered with your provider, for example HarbourEdge.',
                'channel_based' => false,
                'locale_based' => false,
            ], [
                'name' => 'username',
                'title' => 'Account user name (Msegat only)',
                'type' => 'text',
                'channel_based' => false,
                'locale_based' => false,
            ], [
                'name' => 'api_key',
                'title' => 'API key / token (Taqnyat bearer token, Unifonic AppSid, Msegat API key)',
                'type' => 'password',
                'channel_based' => false,
                'locale_based' => false,
            ],
        ],
    ],
];
