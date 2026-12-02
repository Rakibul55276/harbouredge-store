<?php

return [
    'users' => [
        'sessions' => ['powered-by-description' => 'متجر هاربر إيدج · شركة هاربور إدج'],
        'forget-password' => ['create' => ['powered-by-description' => 'متجر هاربر إيدج · شركة هاربور إدج']],
        'reset-password' => ['powered-by-description' => 'متجر هاربر إيدج · شركة هاربور إدج'],
    ],

    'components' => [
        'layouts' => [
            'powered-by' => ['description' => 'متجر هاربر إيدج · شركة هاربور إدج'],
        ],
    ],

    'configuration' => [
        'index' => [
            'sales' => [
                'payment-methods' => [
                    'mailing-address' => 'البيانات البنكية التي تظهر للعملاء (البنك، اسم الحساب، الآيبان)',
                    'money-transfer'  => 'تحويل بنكي',
                ],
            ],
        ],
    ],

    'harbouredge' => [
        'sku' => [
            'category' => 'القسم (يحدد رمز المنتج)',
            'choose'   => 'اختر قسماً…',
            'help'     => 'اختيار القسم يملأ رمز المنتج التالي المتاح، مثل HE-FT-014، ويضع المنتج في هذا القسم. يمكنك تعديل الرمز.',
        ],
    ],

    'footer' => [
        'copy-right' => 'متجر هاربر إيدج · شركة هاربور إدج',
    ],
];
