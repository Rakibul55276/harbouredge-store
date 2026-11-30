<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Webkul\Checkout\Facades\Cart;
use Webkul\Customer\Repositories\CustomerRepository;
use Webkul\Product\Repositories\ProductRepository;
use Webkul\Sales\Repositories\InvoiceRepository;
use Webkul\Sales\Repositories\OrderRepository;
use Webkul\Sales\Repositories\ShipmentRepository;
use Webkul\Sales\Transformers\OrderResource;
use Webkul\Shipping\Facades\Shipping;

/**
 * Showcase data: demo customers and orders in different states, so the admin dashboard,
 * orders list and reports are not empty during a demo.
 *
 * Every demo record uses an @demo.harboureg.com email; --remove deletes them all again.
 *
 * php artisan harbouredge:demo-data
 * php artisan harbouredge:demo-data --remove
 */
class HarbourEdgeDemoData extends Command
{
    /**
     * Email domain that marks demo records.
     */
    public const DEMO_DOMAIN = '@demo.harboureg.com';

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'harbouredge:demo-data {--remove : Delete all demo customers and orders}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create (or remove) demo customers and orders for showcasing the store';

    /**
     * Demo orders: customer, items [sku => qty], region/city/postcode, payment, final state, days ago.
     *
     * @var array<int, array<string, mixed>>
     */
    protected array $orders = [
        ['customer' => ['Fahad', 'Al-Otaibi', 'Gulf Petrochem Services'], 'items' => ['HE-CL-006' => 12, 'HE-FT-011' => 12], 'address' => ['Eastern Province', 'Jubail', '35514'], 'payment' => 'moneytransfer', 'state' => 'completed', 'days' => 12],
        ['customer' => ['Noura', 'Al-Harbi', 'Red Sea Marine Works'], 'items' => ['HE-EY-003' => 20, 'HE-HD-001' => 20, 'HE-HV-001' => 20], 'address' => ['Makkah', 'Jeddah', '23511'], 'payment' => 'moneytransfer', 'state' => 'shipped', 'days' => 6],
        ['customer' => ['Khalid', 'Al-Dossary', 'Dammam Steel Fabrication'], 'items' => ['HE-WD-001' => 4, 'HE-WD-002' => 10, 'HE-CL-008' => 6], 'address' => ['Eastern Province', 'Dammam', '32241'], 'payment' => 'cashondelivery', 'state' => 'invoiced', 'days' => 3],
        ['customer' => ['Mohammed', 'Al-Shehri', 'Riyadh Metro Contractors'], 'items' => ['HE-FT-003' => 30, 'HE-HN-001' => 50], 'address' => ['Riyadh', 'Riyadh', '12271'], 'payment' => 'moneytransfer', 'state' => 'pending', 'days' => 1],
        ['customer' => ['Abdullah', 'Al-Ghamdi', ''], 'items' => ['HE-FT-001' => 1, 'HE-EY-004' => 2], 'address' => ['Al-Qassim', 'Buraydah', '52361'], 'payment' => 'cashondelivery', 'state' => 'completed', 'days' => 9],
        ['customer' => ['Reem', 'Al-Zahrani', 'NEOM Site Logistics'], 'items' => ['HE-FL-001' => 8, 'HE-FL-002' => 8, 'HE-FA-001' => 2], 'address' => ['Tabuk', 'NEOM', '49643'], 'payment' => 'moneytransfer', 'state' => 'invoiced', 'days' => 4],
    ];

    /**
     * Create a new command instance.
     */
    public function __construct(
        protected CustomerRepository $customerRepository,
        protected ProductRepository $productRepository,
        protected OrderRepository $orderRepository,
        protected InvoiceRepository $invoiceRepository,
        protected ShipmentRepository $shipmentRepository,
    ) {
        parent::__construct();
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        if ($this->option('remove')) {
            return $this->remove();
        }

        if (DB::table('orders')->where('customer_email', 'like', '%'.self::DEMO_DOMAIN)->exists()) {
            $this->components->warn('Demo orders already exist. Run with --remove first to recreate them.');

            return self::SUCCESS;
        }

        Event::fake(['checkout.order.save.after', 'sales.invoice.save.after', 'sales.shipment.save.after', 'customer.registration.after']);

        $sourceId = DB::table('inventory_sources')->value('id');

        foreach ($this->orders as $index => $demo) {
            [$first, $last, $company] = $demo['customer'];

            $email = strtolower($first.'.'.$last).self::DEMO_DOMAIN;

            $customer = $this->customerRepository->findOneByField('email', $email)
                ?? $this->customerRepository->create([
                    'first_name' => $first,
                    'last_name' => $last,
                    'email' => $email,
                    'password' => bcrypt(str()->random(24)),
                    'customer_group_id' => 2,
                    'channel_id' => core()->getCurrentChannel()->id,
                    'is_verified' => 1,
                    'status' => 1,
                ]);

            Cart::resetCart();

            Cart::createCart(['customer' => $customer]);

            foreach ($demo['items'] as $sku => $qty) {
                $product = $this->productRepository->findOneByField('sku', $sku);

                Cart::addProduct($product, ['product_id' => $product->id, 'quantity' => $qty]);
            }

            [$region, $city, $postcode] = $demo['address'];

            $address = [
                'company_name' => $company,
                'first_name' => $first,
                'last_name' => $last,
                'email' => $email,
                'address' => ['Industrial Area, Street '.($index + 11)],
                'country' => 'SA',
                'state' => $region,
                'city' => $city,
                'postcode' => $postcode,
                'phone' => '05'.str_pad((string) (51234560 + $index), 8, '0', STR_PAD_LEFT),
                'use_for_shipping' => true,
            ];

            Cart::saveAddresses(['billing' => $address]);

            Shipping::collectRates();

            Cart::saveShippingMethod('hedelivery_hedelivery');

            Cart::savePaymentMethod(['method' => $demo['payment']]);

            Cart::collectTotals();

            $order = $this->orderRepository->create((new OrderResource(Cart::getCart()))->jsonSerialize());

            Cart::deActivateCart();

            $this->advance($order, $demo['state'], $sourceId);

            $date = Carbon::now()->subDays($demo['days'])->setTime(9 + $index, 15);

            DB::table('orders')->where('id', $order->id)->update(['created_at' => $date, 'updated_at' => $date]);

            $this->line("  Order #{$order->increment_id}  {$first} {$last}  ".core()->formatBasePrice($order->base_grand_total)."  {$demo['state']}");
        }

        $this->components->info('Demo orders created. Remove them before going live: php artisan harbouredge:demo-data --remove');

        return self::SUCCESS;
    }

    /**
     * Move an order to its demo state: invoiced (paid), shipped or completed.
     */
    protected function advance($order, string $state, int $sourceId): void
    {
        if ($state === 'pending') {
            return;
        }

        $items = $order->items->mapWithKeys(fn ($item) => [$item->id => $item->qty_ordered])->all();

        $this->invoiceRepository->create(['order_id' => $order->id, 'invoice' => ['items' => $items]]);

        if ($state === 'invoiced') {
            return;
        }

        $shipmentItems = $order->items->mapWithKeys(fn ($item) => [$item->id => [$sourceId => $item->qty_ordered]])->all();

        $this->shipmentRepository->create([
            'order_id' => $order->id,
            'shipment' => [
                'carrier_title' => 'HarbourEdge Delivery',
                'track_number' => 'HE'.str_pad((string) $order->id, 8, '0', STR_PAD_LEFT),
                'source' => $sourceId,
                'items' => $shipmentItems,
            ],
        ]);

        if ($state === 'completed') {
            $this->orderRepository->update(['status' => 'completed'], $order->id);
        }
    }

    /**
     * Delete all demo orders and customers.
     */
    protected function remove(): int
    {
        $orderIds = DB::table('orders')->where('customer_email', 'like', '%'.self::DEMO_DOMAIN)->pluck('id');

        DB::transaction(function () use ($orderIds) {
            DB::table('orders')->whereIn('id', $orderIds)->delete();

            DB::table('cart')->where('customer_email', 'like', '%'.self::DEMO_DOMAIN)->delete();

            DB::table('customers')->where('email', 'like', '%'.self::DEMO_DOMAIN)->delete();
        });

        $this->call('indexer:index');

        $this->components->info("Removed {$orderIds->count()} demo orders and their customers.");

        return self::SUCCESS;
    }
}
