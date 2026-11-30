<?php

use App\Shipping\Saudi\DeliveryCarrier;
use App\Shipping\Saudi\PickupCarrier;

return [
    'hedelivery' => [
        'code' => 'hedelivery',
        'class' => DeliveryCarrier::class,
        'title' => 'HarbourEdge Delivery',
        'description' => 'Delivery across Saudi Arabia',
        'active' => true,
        'zone_a_regions' => 'Eastern Province',
        'zone_a_rate' => '20',
        'zone_a_days' => '1-2',
        'zone_b_regions' => 'Riyadh,Makkah,Madinah,Al-Qassim',
        'zone_b_rate' => '35',
        'zone_b_days' => '2-4',
        'zone_c_rate' => '50',
        'zone_c_days' => '3-6',
        'free_threshold' => '500',
    ],

    'hepickup' => [
        'code' => 'hepickup',
        'class' => PickupCarrier::class,
        'title' => 'Pickup from Jubail warehouse',
        'description' => 'Free. Collect from our Jubail warehouse, usually ready the next working day.',
        'active' => true,
    ],
];
