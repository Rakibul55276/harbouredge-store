<?php

return [
    'harbouredge' => [
        'wallet' => [
            'title'             => 'Wallet',
            'balance'           => 'Available balance',
            'subtitle'          => 'Store credit you can spend on any order.',
            'how'               => 'Choose “Wallet balance” as the payment method at checkout. It appears when your balance covers the order total.',
            'history'           => 'History',
            'empty'             => 'No wallet activity yet. Refunds and credit from HarbourEdge will appear here.',
            'shop'              => 'Start shopping',
            'order'             => 'Order #:order',
            'checkout-balance'  => 'Available balance: :balance',
            'insufficient'      => 'Your wallet balance does not cover this order. Please choose another payment method.',
            'sign-in'           => 'Please sign in to use your wallet.',
            'order-reason'      => 'Payment for order #:order',
            'refund-reason'     => 'Refund for order #:order',
            'types'             => [
                'credit' => 'Credit added',
                'debit'  => 'Credit removed',
                'order'  => 'Order payment',
                'refund' => 'Refund',
            ],
        ],
        'storefront' => [
            'nav' => [
                'label'      => 'Main',
                'home'       => 'Home',
                'categories' => 'Categories',
                'cart'       => 'Cart',
                'account'    => 'Account',
            ],
        ],

        'tracking' => [
            'title'     => 'Order status',
            'shipment'  => 'Shipment',
            'carrier'   => 'Carrier',
            'number'    => 'Tracking number',
            'help'      => 'Questions about this order? Chat with us on WhatsApp and mention the order number.',
            'sign-in'   => 'Please sign in to see your orders.',
            'not-found' => 'Order not found.',
            'status'    => [
                'received'         => 'Order received',
                'awaiting_payment' => 'Awaiting payment',
                'confirmed'        => 'Confirmed',
                'shipped'          => 'Shipped',
                'delivered'        => 'Delivered',
                'canceled'         => 'Cancelled',
                'refunded'         => 'Refunded',
            ],
            'step' => [
                'received'  => 'Order placed',
                'confirmed' => 'Payment confirmed',
                'shipped'   => 'Shipped',
                'delivered' => 'Delivered',
                'canceled'  => 'Cancelled',
                'refunded'  => 'Refunded',
            ],
        ],
        'order-note' => [
            'label'       => 'Order notes',
            'optional'    => '(optional)',
            'placeholder' => 'Anything we should know? For example delivery time, site contact, or certificates you need.',
            'saved'       => 'Note saved',
            'not-saved'   => 'Could not save the note. Please try again.',
            'yours'       => 'Your note',
            'no-cart'     => 'Your cart is empty.',
        ],
        'guest-account' => [
            'title'  => 'Track this order with an account',
            'text'   => 'Create a free account in a few seconds to follow this order, download invoices and check out faster next time.',
            'button' => 'Create my account',
        ],
        'bank-transfer' => [
            'title' => 'Pay by bank transfer',
            'intro' => 'Please transfer :amount and write order number #:order as the payment reference.',
            'after' => 'We prepare your order as soon as the transfer reaches our account. Questions? Chat with us on WhatsApp.',
        ],
        'shipping' => [
            'delivery-description' => 'Delivery to :region in :days working days',
            'only-saudi'           => 'We currently deliver within Saudi Arabia only.',
            'choose-region'        => 'Please choose your region.',
            'postcode'             => 'Enter the 5-digit postal code from your National Address (e.g. 35514).',
            'phone'                => 'Enter a Saudi mobile number, e.g. 05XXXXXXXX.',
            'use-location'         => 'Use my current location',
            'locating'             => 'Finding your location…',
            'located'              => 'Address filled from your location. Please check the street and building number.',
            'locate-denied'        => 'Location access was not allowed. You can type your address instead.',
            'locate-failed'        => 'We could not find your address from your location. Please type it instead.',
            'outside-saudi'        => 'Your location appears to be outside Saudi Arabia. We currently deliver within Saudi Arabia only.',
            'region'               => 'Region',
            'select-region'        => 'Select your region',
            'city-hint'            => 'Start typing your city',
            'estimate-title'       => 'Delivery',
            'estimate-to'          => 'Delivery to',
            'estimate-line'        => ':price · :days working days',
            'estimate-free'        => 'Free delivery · :days working days',
            'estimate-free-from'   => 'Free delivery on orders over :amount',
            'estimate-pickup'      => 'Or collect free from our Jubail warehouse',
            'detect'               => 'Detect',
            'saudi-only-note'      => 'We deliver across Saudi Arabia.',
        ],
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
            'api'                   => [
                'select-method'  => 'Choose Moyasar as the payment method for this cart first.',
                'unavailable'    => 'Card payments are not available right now. Please choose another payment method.',
                'payment-id'     => 'A valid Moyasar payment id is required.',
                'token-required' => 'Send the cart or customer token in the Authorization header (Bearer).',
                'cart-not-found' => 'No active cart was found for this token.',
                'return-title'   => 'Payment step finished',
                'return-text'    => 'You can return to the HarbourEdge app.',
            ],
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
        'engage' => [
            'whatsapp' => [
                'button'  => 'Chat with us',
                'label'   => 'Chat with HarbourEdge on WhatsApp',
                'message' => 'Hello HarbourEdge, I have a question about: :page (:url)',
            ],
            'free-delivery' => [
                'remaining' => 'Add :amount more to get FREE delivery',
                'reached'   => 'You have unlocked FREE delivery!',
            ],
            'stock' => [
                'low' => 'Only :qty left in stock. Order soon.',
            ],
            'savings' => [
                'item'  => 'You save :amount (:percent)',
                'total' => 'You save',
            ],
            'recently-viewed' => [
                'title' => 'Recently viewed',
            ],
        ],
        'quote' => [
            'api' => [
                'sign-in'      => 'Sign in to your company account to request a quote.',
                'company-only' => 'Quotes are available for company accounts. Register your company on the website first.',
                'empty-cart'   => 'Add products to your cart before requesting a quote.',
            ],
            'request' => 'Request Quote',
            'info'    => 'Need bulk or project quantities? Add to cart and request a quote.',
        ],
    ],

    'components' => [
        'layouts' => [
            'header' => [
                'desktop' => ['bottom' => ['bagisto' => 'HarbourEdge']],
                'mobile'  => ['bagisto' => 'HarbourEdge'],
            ],

            'footer' => [
                'footer-text'          => '© :current_year HARBOUR EDGE Company · CR 7052965014 · VAT 314482276100003. All rights reserved.',
                'newsletter-text'      => 'Get safety offers and new arrivals',
                'subscribe-stay-touch' => 'Subscribe for PPE deals and product updates.',
            ],
        ],
    ],

    'checkout' => [
        'cart' => ['index' => ['bagisto' => 'HarbourEdge']],
    ],

    'customers' => [
        'login-form'      => ['bagisto' => 'HarbourEdge', 'show-password' => 'Show Password', 'footer' => '© :current_year HarbourEdge Company Limited. All rights reserved.'],
        'signup-form'     => ['bagisto' => 'HarbourEdge', 'footer' => '© :current_year HarbourEdge Company Limited. All rights reserved.'],
        'forgot-password' => ['bagisto' => 'HarbourEdge', 'footer' => '© :current_year HarbourEdge Company Limited. All rights reserved.'],
        'reset-password'  => ['bagisto' => 'HarbourEdge', 'footer' => '© :current_year HarbourEdge Company Limited. All rights reserved.'],
    ],
];
