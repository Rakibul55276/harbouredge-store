<?php

use App\Shipping\Saudi\SaudiRegions;

$regionOptions = array_map(
    fn ($code) => ['title' => $code, 'value' => $code],
    SaudiRegions::codes()
);

$field = fn (string $name, string $title, string $type = 'text', array $extra = []) => array_merge([
    'name' => $name,
    'title' => $title,
    'type' => $type,
    'channel_based' => true,
    'locale_based' => false,
], $extra);

return [
    [
        'key' => 'sales.carriers.hedelivery',
        'name' => 'HarbourEdge Delivery (Saudi Arabia)',
        'info' => 'Delivery price by region of the shipping address. Zone A and Zone B list their regions; every other region uses Zone C. Prices include VAT. Set the free delivery amount to 0 to switch free delivery off.',
        'sort' => 0,
        'fields' => [
            $field('active', 'admin::app.configuration.index.sales.shipping-methods.flat-rate-shipping.status', 'boolean'),
            $field('title', 'admin::app.configuration.index.sales.shipping-methods.flat-rate-shipping.title', 'text', ['locale_based' => true, 'validation' => 'required']),
            $field('zone_a_regions', 'Zone A regions', 'multiselect', ['options' => $regionOptions]),
            $field('zone_a_rate', 'Zone A price (SAR)', 'text', ['validation' => 'required|numeric|min:0']),
            $field('zone_a_days', 'Zone A delivery time (days, e.g. 1-2)', 'text', ['validation' => 'required']),
            $field('zone_b_regions', 'Zone B regions', 'multiselect', ['options' => $regionOptions]),
            $field('zone_b_rate', 'Zone B price (SAR)', 'text', ['validation' => 'required|numeric|min:0']),
            $field('zone_b_days', 'Zone B delivery time (days)', 'text', ['validation' => 'required']),
            $field('zone_c_rate', 'Zone C price (SAR, all other regions)', 'text', ['validation' => 'required|numeric|min:0']),
            $field('zone_c_days', 'Zone C delivery time (days)', 'text', ['validation' => 'required']),
            $field('free_threshold', 'Free delivery from order total (SAR, 0 = off)', 'text', ['validation' => 'required|numeric|min:0']),
        ],
    ], [
        'key' => 'sales.carriers.hepickup',
        'name' => 'Pickup from warehouse',
        'info' => 'Free collection from the HarbourEdge warehouse in Jubail.',
        'sort' => 1,
        'fields' => [
            $field('active', 'admin::app.configuration.index.sales.shipping-methods.free-shipping.status', 'boolean'),
            $field('title', 'admin::app.configuration.index.sales.shipping-methods.free-shipping.title', 'text', ['locale_based' => true, 'validation' => 'required']),
            $field('description', 'admin::app.configuration.index.sales.shipping-methods.free-shipping.description', 'textarea', ['locale_based' => true]),
        ],
    ],
];
