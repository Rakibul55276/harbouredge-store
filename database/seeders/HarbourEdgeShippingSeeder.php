<?php

namespace Database\Seeders;

use App\Shipping\Saudi\SaudiRegions;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Webkul\Core\Repositories\CoreConfigRepository;

/**
 * Saudi delivery setup: the 13 regions as states (English and Arabic), country/region/postcode
 * required, HarbourEdge delivery and pickup on, Bagisto's demo flat-rate and free shipping off.
 *
 * Safe to run again; it never changes rates already edited in admin.
 *
 * php artisan db:seed --class="Database\Seeders\HarbourEdgeShippingSeeder"
 */
class HarbourEdgeShippingSeeder extends Seeder
{
    /**
     * Create a new seeder instance.
     */
    public function __construct(protected CoreConfigRepository $coreConfigRepository) {}

    /**
     * Run the seeder.
     */
    public function run(): void
    {
        $this->seedRegions();

        $this->coreConfigRepository->create([
            'locale' => 'en',
            'channel' => 'default',
            'customer' => [
                'address' => [
                    'requirements' => ['country' => 1, 'state' => 1, 'postcode' => 1],
                ],
            ],
            'sales' => [
                'carriers' => [
                    'flatrate' => ['active' => 0],
                    'free' => ['active' => 0],
                    'hedelivery' => ['active' => 1],
                    'hepickup' => ['active' => 1],
                ],
            ],
        ]);

        foreach ([
            'en' => ['HarbourEdge Delivery', 'Pickup from Jubail warehouse', 'Free. Collect from our Jubail warehouse, usually ready the next working day.'],
            'ar' => ['توصيل هاربر إيدج', 'الاستلام من مستودع الجبيل', 'مجاناً. استلم طلبك من مستودعنا في الجبيل، عادةً يكون جاهزاً في يوم العمل التالي.'],
        ] as $locale => [$deliveryTitle, $pickupTitle, $pickupDescription]) {
            $this->coreConfigRepository->create([
                'locale' => $locale,
                'channel' => 'default',
                'sales' => [
                    'carriers' => [
                        'hedelivery' => ['title' => $deliveryTitle],
                        'hepickup' => ['title' => $pickupTitle, 'description' => $pickupDescription],
                    ],
                ],
            ]);
        }
    }

    /**
     * Add the Saudi regions as country states with Arabic translations.
     */
    protected function seedRegions(): void
    {
        $countryId = DB::table('countries')->where('code', 'SA')->value('id');

        foreach (SaudiRegions::REGIONS as $code => $region) {
            $stateId = DB::table('country_states')->where('country_code', 'SA')->where('code', $code)->value('id')
                ?? DB::table('country_states')->insertGetId([
                    'country_id' => $countryId,
                    'country_code' => 'SA',
                    'code' => $code,
                    'default_name' => $region['en'],
                ]);

            foreach (['en' => $region['en'], 'ar' => $region['ar']] as $locale => $name) {
                DB::table('country_state_translations')->updateOrInsert(
                    ['country_state_id' => $stateId, 'locale' => $locale],
                    ['default_name' => $name]
                );
            }
        }
    }
}
