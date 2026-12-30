<?php

return [
    [
        'key' => 'sales.checkout.harbouredge_maps',
        'name' => 'Delivery location (GPS, Google Maps and National Address)',
        'info' => 'Customers can use GPS at checkout, confirm the exact spot on a Google map, and the pin is saved with the order. Without keys, GPS still fills in the address but no map is shown.',
        'sort' => 9,
        'fields' => [
            [
                'name' => 'browser_key',
                'title' => 'Google Maps key for the website (Maps JavaScript API)',
                'type' => 'text',
                'info' => 'Restrict it in Google Cloud to the website shop.harboureg.com/*. This key is visible in the page, which is normal for Google Maps.',
                'channel_based' => false,
                'locale_based' => false,
            ], [
                'name' => 'server_key',
                'title' => 'Google key for address lookup (Geocoding API)',
                'type' => 'password',
                'info' => 'A separate key restricted to the Geocoding API. Used by the server to turn the pin into street, district, city and postcode.',
                'channel_based' => false,
                'locale_based' => false,
            ], [
                'name' => 'spl_key',
                'title' => 'Saudi Post National Address API key (optional)',
                'type' => 'password',
                'info' => 'From api.address.gov.sa. When set, a customer can type their short address (e.g. RRRD2929) and the rest of the address fills in.',
                'channel_based' => false,
                'locale_based' => false,
            ],
        ],
    ],
];
