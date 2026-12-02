<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Webkul\Core\Repositories\CoreConfigRepository;

/**
 * Payment settings for the Saudi store: Moyasar on, Saudi-friendly titles for bank transfer and
 * cash on delivery, and gateways that cannot take SAR (PayPal, Stripe, Razorpay...) switched off.
 *
 * It never writes the Moyasar API keys, so it is safe to run after the keys have been entered.
 *
 * php artisan db:seed --class="Database\Seeders\HarbourEdgePaymentSeeder"
 */
class HarbourEdgePaymentSeeder extends Seeder
{
    /**
     * Gateways that do not fit a Saudi store.
     *
     * @var array<int, string>
     */
    protected array $disabled = [
        'paypal_standard',
        'paypal_smart_button',
        'stripe',
        'razorpay',
        'payu',
        'phonepe',
        'payglocal',
    ];

    /**
     * Create a new seeder instance.
     */
    public function __construct(protected CoreConfigRepository $coreConfigRepository) {}

    /**
     * Run the seeder.
     */
    public function run(): void
    {
        $titles = [
            'en' => [
                'moyasar' => ['Card, mada, Apple Pay or STC Pay', 'Pay securely with mada, Visa, Mastercard, Apple Pay or STC Pay.'],
                'moneytransfer' => ['Bank Transfer', 'For company and bulk orders. Our bank details are shown as soon as you place the order.'],
                'cashondelivery' => ['Cash on Delivery', 'Pay in cash or by card when your order is delivered.'],
            ],
            'ar' => [
                'moyasar' => ['بطاقة مدى أو Apple Pay أو STC Pay', 'ادفع بأمان عبر مدى أو فيزا أو ماستركارد أو Apple Pay أو STC Pay.'],
                'moneytransfer' => ['تحويل بنكي', 'لطلبات الشركات والكميات الكبيرة. تظهر بياناتنا البنكية فور إتمام الطلب.'],
                'cashondelivery' => ['الدفع عند الاستلام', 'ادفع نقداً أو بالبطاقة عند استلام طلبك.'],
            ],
        ];

        foreach ($titles as $locale => $methods) {
            $paymentMethods = [];

            foreach ($methods as $code => [$title, $description]) {
                $paymentMethods[$code] = ['title' => $title, 'description' => $description];
            }

            $this->coreConfigRepository->create([
                'locale' => $locale,
                'channel' => 'default',
                'sales' => ['payment_methods' => $paymentMethods],
            ]);
        }

        $flags = [
            'moyasar' => ['active' => 1, 'sort' => 1],
            'moneytransfer' => ['active' => 1, 'sort' => 2],
            'cashondelivery' => ['active' => 1, 'sort' => 3],
        ];

        foreach ($this->disabled as $code) {
            $flags[$code] = ['active' => 0];
        }

        $this->coreConfigRepository->create([
            'locale' => 'en',
            'channel' => 'default',
            'sales' => ['payment_methods' => $flags],
        ]);
    }
}
