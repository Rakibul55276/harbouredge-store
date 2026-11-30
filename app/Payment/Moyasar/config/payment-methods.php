<?php

use App\Payment\Moyasar\MoyasarPayment;

return [
    'moyasar' => [
        'class' => MoyasarPayment::class,
        'code' => 'moyasar',
        'title' => 'Card, mada, Apple Pay or STC Pay',
        'description' => 'Pay securely with mada, Visa, Mastercard, Apple Pay or STC Pay.',
        'active' => true,
        'publishable_key' => '',
        'secret_key' => '',
        'methods' => 'creditcard,applepay,stcpay',
        'sort' => 1,
    ],
];
