<?php

return [
    'users' => [
        'sessions' => ['powered-by-description' => 'HarbourEdge Store · HARBOUR EDGE Company'],
        'forget-password' => ['create' => ['powered-by-description' => 'HarbourEdge Store · HARBOUR EDGE Company']],
        'reset-password' => ['powered-by-description' => 'HarbourEdge Store · HARBOUR EDGE Company'],
    ],

    'components' => [
        'layouts' => [
            'powered-by' => ['description' => 'HarbourEdge Store · HARBOUR EDGE Company'],
        ],
    ],

    'configuration' => [
        'index' => [
            'sales' => [
                'payment-methods' => [
                    'mailing-address' => 'Bank details shown to customers (bank, account name, IBAN)',
                    'money-transfer'  => 'Bank Transfer',
                ],
            ],
        ],
    ],

    'harbouredge' => [
        'wallet' => [
            'title'     => 'Wallet (store credit)',
            'balance'   => 'Balance',
            'add'       => 'Add credit',
            'deduct'    => 'Deduct credit',
            'amount'    => 'Amount (SAR)',
            'reason'    => 'Reason the customer will see',
            'reason-placeholder' => 'e.g. Welcome bonus, Refund for order #1024',
            'save'      => 'Save',
            'recent'    => 'Recent activity',
            'none'      => 'No activity yet.',
            'saved'     => 'Wallet updated. New balance: :balance',
            'too-much'  => 'You cannot deduct more than the customer’s balance.',
        ],
        'fulfilment' => [
            'title'           => 'Fulfilment',
            'next'            => 'Next step',
            'mark-delivered'  => 'Mark as delivered',
            'note'            => 'Received by (optional)',
            'whatsapp'        => 'WhatsApp update (:language)',
            'ship-first'      => 'Ship the order before marking it delivered.',
            'delivered-saved' => 'Order marked as delivered. The customer now sees it as delivered.',
            'step'            => [
                'received'  => 'Order placed',
                'confirmed' => 'Paid',
                'shipped'   => 'Shipped',
                'delivered' => 'Delivered',
            ],
            'hint'            => [
                'received'         => 'Check the order, then click Invoice above once payment is received (card payments are invoiced automatically).',
                'awaiting_payment' => 'Waiting for the bank transfer. When the money arrives, click Invoice above to confirm payment.',
                'confirmed'        => 'Pack the items, then click Ship above and enter the carrier and tracking number.',
                'shipped'          => 'When the customer receives the parcel, click Mark as delivered.',
                'delivered'        => 'Done. This order has been delivered.',
                'canceled'         => 'This order was cancelled. Nothing more to do.',
                'refunded'         => 'This order was refunded. Nothing more to do.',
            ],
            'wa'              => [
                'received'         => 'Hello :name, thank you for your HarbourEdge order #:order. We are preparing it now.',
                'awaiting_payment' => 'Hello :name, your HarbourEdge order #:order (:total) is waiting for your bank transfer. Please send the payment and share the receipt here.',
                'confirmed'        => 'Hello :name, your payment for HarbourEdge order #:order is confirmed. We will ship it soon.',
                'shipped'          => 'Hello :name, your HarbourEdge order #:order has been shipped :carrier. Tracking number: :tracking.',
                'delivered'        => 'Hello :name, your HarbourEdge order #:order has been delivered. Thank you for shopping with us!',
                'canceled'         => 'Hello :name, your HarbourEdge order #:order was cancelled.',
                'refunded'         => 'Hello :name, your HarbourEdge order #:order was refunded.',
            ],
        ],

        'sku' => [
            'category' => 'Category (sets the SKU)',
            'choose'   => 'Choose a category…',
            'help'     => 'Choosing a category fills in the next free SKU, e.g. HE-FT-014, and puts the product in that category. You can still edit the SKU.',
        ],
    ],

    'footer' => [
        'copy-right' => 'HarbourEdge Store · HARBOUR EDGE Company',
    ],
];
