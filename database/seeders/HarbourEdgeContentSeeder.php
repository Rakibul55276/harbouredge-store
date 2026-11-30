<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Webkul\Core\Repositories\CoreConfigRepository;

/**
 * Company details, invoice seller details, admin branding, footer contact links and the
 * policy pages in English and Arabic.
 *
 * php artisan db:seed --class="Database\Seeders\HarbourEdgeContentSeeder"
 */
class HarbourEdgeContentSeeder extends Seeder
{
    /**
     * Company identity used across the store.
     */
    public const COMPANY = [
        'name' => 'HARBOUR EDGE Company',
        'cr' => '7052965014',
        'vat' => '314482276100003',
        'email' => 'info@harbouredgesa.com',
        'phone' => '+966 57 275 3118',
        'phone_link' => '+966572753118',
        'address' => 'Building 7830, Al Usul Street, Al Safat District',
        'city' => 'Jubail',
        'zipcode' => '35514',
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
        $this->seedConfiguration();

        $this->seedPages();

        $this->seedFooterLinks();
    }

    /**
     * Seller details for invoices, invoice numbering, admin logo and favicon.
     */
    protected function seedConfiguration(): void
    {
        $brand = database_path('data/harbouredge/brand');

        Storage::put('configuration/harbouredge-admin-logo.png', file_get_contents($brand.'/logo-dark-horizontal.png'));

        Storage::put('configuration/harbouredge-favicon.png', file_get_contents($brand.'/logo-dark-icon.png'));

        Storage::put('configuration/harbouredge-invoice-logo.png', file_get_contents($brand.'/logo-dark-horizontal.png'));

        $company = self::COMPANY;

        $this->coreConfigRepository->create([
            'locale' => 'en',
            'channel' => 'default',
            'general' => [
                'design' => [
                    'admin_logo' => [
                        'logo_image' => 'configuration/harbouredge-admin-logo.png',
                        'favicon' => 'configuration/harbouredge-favicon.png',
                    ],
                ],
            ],
            'sales' => [
                'shipping' => [
                    'origin' => [
                        'country' => 'SA',
                        'state' => 'Eastern Province',
                        'city' => $company['city'],
                        'address' => $company['address'],
                        'zipcode' => $company['zipcode'],
                        'store_name' => $company['name'],
                        'vat_number' => $company['vat'],
                        'contact' => $company['phone'].' · '.$company['email'],
                    ],
                ],
                'invoice_settings' => [
                    'invoice_number' => [
                        'invoice_number_prefix' => 'HE-INV-',
                        'invoice_number_length' => 6,
                    ],
                    'pdf_print_outs' => [
                        'invoice_id' => 1,
                        'order_id' => 1,
                        'logo' => 'configuration/harbouredge-invoice-logo.png',
                        'footer_text' => $company['name'].' · CR '.$company['cr'].' · VAT '.$company['vat'].' · '.$company['email'].' · '.$company['phone'],
                    ],
                ],
            ],
        ]);
    }

    /**
     * Replace Bagisto's placeholder CMS pages with HarbourEdge policies.
     */
    protected function seedPages(): void
    {
        $pages = require database_path('data/harbouredge/pages.php');

        foreach ($pages as $urlKey => $content) {
            $content = is_string($content) ? $pages[$content] : $content;

            $pageId = DB::table('cms_page_translations')->where('url_key', $urlKey)->value('cms_page_id');

            if (! $pageId) {
                continue;
            }

            foreach ($content as $locale => [$title, $html]) {
                DB::table('cms_page_translations')->updateOrInsert(
                    ['cms_page_id' => $pageId, 'locale' => $locale],
                    [
                        'url_key' => $urlKey,
                        'page_title' => $title,
                        'html_content' => $html,
                        'meta_title' => $title.($locale === 'ar' ? ' | هاربر إيدج' : ' | HarbourEdge'),
                        'meta_description' => strip_tags(mb_substr(strip_tags($html), 0, 155)),
                        'meta_keywords' => $title,
                    ]
                );
            }
        }
    }

    /**
     * Footer: shop and policy links plus a contact column.
     */
    protected function seedFooterLinks(): void
    {
        $sectionId = DB::table('theme_sections')->where('type', 'footer_links')->where('channel_id', 1)->value('id');

        if (! $sectionId) {
            return;
        }

        $url = rtrim(config('app.url'), '/');

        $company = self::COMPANY;

        foreach (['en', 'ar'] as $locale) {
            $ar = $locale === 'ar';

            $links = [
                'column_1' => [
                    ['url' => $url.'/page/about-us', 'title' => $ar ? 'من نحن' : 'About Us', 'sort_order' => 1],
                    ['url' => $url.'/contact-us', 'title' => $ar ? 'اتصل بنا' : 'Contact Us', 'sort_order' => 2],
                    ['url' => $url.'/page/customer-service', 'title' => $ar ? 'خدمة العملاء' : 'Customer Service', 'sort_order' => 3],
                    ['url' => $url.'/customer/register', 'title' => $ar ? 'افتح حساب شركة' : 'Open a Company Account', 'sort_order' => 4],
                ],
                'column_2' => [
                    ['url' => $url.'/page/shipping-policy', 'title' => $ar ? 'سياسة الشحن' : 'Shipping Policy', 'sort_order' => 1],
                    ['url' => $url.'/page/return-policy', 'title' => $ar ? 'سياسة الاسترجاع' : 'Return Policy', 'sort_order' => 2],
                    ['url' => $url.'/page/payment-policy', 'title' => $ar ? 'سياسة الدفع' : 'Payment Policy', 'sort_order' => 3],
                    ['url' => $url.'/page/privacy-policy', 'title' => $ar ? 'سياسة الخصوصية' : 'Privacy Policy', 'sort_order' => 4],
                    ['url' => $url.'/page/terms-conditions', 'title' => $ar ? 'الشروط والأحكام' : 'Terms & Conditions', 'sort_order' => 5],
                ],
                'column_3' => [
                    ['url' => 'tel:'.$company['phone_link'], 'title' => '☎ '.$company['phone'], 'sort_order' => 1],
                    ['url' => 'https://wa.me/'.ltrim($company['phone_link'], '+'), 'title' => $ar ? 'واتساب' : 'WhatsApp', 'sort_order' => 2],
                    ['url' => 'mailto:'.$company['email'], 'title' => $company['email'], 'sort_order' => 3],
                    ['url' => $url.'/page/about-us', 'title' => ($ar ? 'الجبيل ' : 'Jubail ').$company['zipcode'].($ar ? '، المملكة العربية السعودية' : ', Saudi Arabia'), 'sort_order' => 4],
                ],
            ];

            DB::table('theme_section_translations')->updateOrInsert(
                ['section_id' => $sectionId, 'locale' => $locale],
                ['options' => json_encode($links, JSON_UNESCAPED_UNICODE)]
            );
        }
    }
}
