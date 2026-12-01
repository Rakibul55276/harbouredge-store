<?php

return [
    /*
    |--------------------------------------------------------------------------
    | WhatsApp
    |--------------------------------------------------------------------------
    |
    | International number without "+" or spaces, used by the chat button on every storefront page.
    |
    */
    'whatsapp' => env('HARBOUREDGE_WHATSAPP', '966572753118'),

    /*
    |--------------------------------------------------------------------------
    | Low stock
    |--------------------------------------------------------------------------
    |
    | Products with this many units or fewer show an "only a few left" note. 0 turns it off.
    |
    */
    'low_stock_threshold' => (int) env('HARBOUREDGE_LOW_STOCK', 10),

    /*
    |--------------------------------------------------------------------------
    | Recently viewed
    |--------------------------------------------------------------------------
    |
    | How many recently viewed products the browser remembers.
    |
    */
    'recently_viewed' => 12,
];
