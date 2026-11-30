<?php

return [
    'harbouredge' => [
        'moyasar' => [
            'page-title'            => 'Secure payment',
            'heading'               => 'Complete your payment',
            'subheading'            => 'Pay with mada, Visa, Mastercard, Apple Pay or STC Pay. Your order is confirmed as soon as the payment succeeds.',
            'secure'                => 'Payments are processed securely by Moyasar. HarbourEdge never sees or stores your card details.',
            'summary'               => 'Order summary',
            'items'                 => 'Items (:count)',
            'shipping'              => 'Shipping',
            'discount'              => 'Discount',
            'vat'                   => 'Includes VAT (15%)',
            'total'                 => 'Total to pay',
            'back'                  => 'Back to checkout',
            'not-started'           => 'Your payment session expired. Please place the order again.',
            'verify-failed'         => 'We could not confirm the payment with Moyasar. If you were charged, contact us before paying again.',
            'declined'              => 'The payment was not completed. Please try again or use another payment method.',
            'mismatch'              => 'The payment amount did not match your cart, so the order was not placed. Please contact us.',
            'refund-no-transaction' => 'No Moyasar payment was found for this order, so it cannot be refunded automatically.',
            'refund-failed'         => 'Moyasar refused the refund: :message',
        ],
        'payment-icons' => [
            'label' => 'Accepted payment methods',
        ],
        'header-offer' => [
            'title' => 'Company accounts get special pricing and credit terms.',
            'link'  => 'Open an account',
        ],
        'quote' => [
            'request' => 'Request Quote',
            'info'    => 'Need bulk or project quantities? Add to cart and request a quote.',
        ],
    ],

    'components' => [
        'layouts' => [
            'footer' => [
                'footer-text'          => '© :current_year HarbourEdge Company Limited. All rights reserved.',
                'newsletter-text'      => 'Get safety offers and new arrivals',
                'subscribe-stay-touch' => 'Subscribe for PPE deals and product updates.',
            ],
        ],
    ],

    'customers' => [
        'login-form'      => ['footer' => '© :current_year HarbourEdge Company Limited. All rights reserved.'],
        'signup-form'     => ['footer' => '© :current_year HarbourEdge Company Limited. All rights reserved.'],
        'forgot-password' => ['footer' => '© :current_year HarbourEdge Company Limited. All rights reserved.'],
        'reset-password'  => ['footer' => '© :current_year HarbourEdge Company Limited. All rights reserved.'],
    ],
];
