<?php

use App\Wallet\WalletPayment;

return [
    'wallet' => [
        'class' => WalletPayment::class,
        'code' => 'wallet',
        'title' => 'Wallet balance',
        'description' => 'Pay with your HarbourEdge store credit.',
        'active' => true,
        'sort' => 0,
    ],
];
