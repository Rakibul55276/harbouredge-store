<?php

use App\Orders\OrderTimeline;
use Webkul\Customer\Models\Customer;
use Webkul\Sales\Models\Invoice;
use Webkul\Sales\Models\Order;
use Webkul\Sales\Models\OrderPayment;
use Webkul\Sales\Models\Shipment;
use Webkul\Shop\Tests\ShopTestCase;

use function Pest\Laravel\getJson;

uses(ShopTestCase::class);

/**
 * A customer's order in the given status, paid by bank transfer.
 */
function trackedOrder(Customer $customer, string $status = 'pending'): Order
{
    $currency = core()->getBaseCurrencyCode();

    $order = Order::factory()->create([
        'status' => $status,
        'customer_id' => $customer->id,
        'customer_type' => $customer->getMorphClass(),
        'customer_email' => $customer->email,
        'is_guest' => 0,
        'base_currency_code' => $currency,
        'order_currency_code' => $currency,
        'channel_currency_code' => $currency,
    ]);

    OrderPayment::factory()->create(['order_id' => $order->id, 'method' => 'moneytransfer']);

    return $order->refresh();
}

it('reports a new order as received with the later steps still to come', function () {
    $timeline = app(OrderTimeline::class)->for(trackedOrder(Customer::factory()->create()));

    expect($timeline['status'])->toBe('received')
        ->and(collect($timeline['steps'])->pluck('done', 'key')->all())
        ->toBe(['received' => true, 'confirmed' => false, 'shipped' => false, 'delivered' => false]);
});

it('marks payment confirmed once the order is invoiced', function () {
    $order = trackedOrder(Customer::factory()->create(), 'processing');

    Invoice::factory()->create(['order_id' => $order->id, 'state' => 'paid']);

    $timeline = app(OrderTimeline::class)->for($order->refresh());

    expect($timeline['status'])->toBe('confirmed')
        ->and($timeline['steps'][1]['done'])->toBeTrue()
        ->and($timeline['steps'][1]['date'])->not->toBeNull();
});

it('shows shipping with the carrier and tracking number', function () {
    $order = trackedOrder(Customer::factory()->create(), 'processing');

    Shipment::factory()->create(['order_id' => $order->id, 'carrier_title' => 'SMSA Express', 'track_number' => 'SMSA123456']);

    $timeline = app(OrderTimeline::class)->for($order->refresh());

    expect($timeline['status'])->toBe('shipped')
        ->and($timeline['shipments'][0])->toMatchArray(['carrier' => 'SMSA Express', 'track_number' => 'SMSA123456'])
        ->and($timeline['steps'][2]['done'])->toBeTrue();
});

it('reports completed orders as delivered and cancelled orders as cancelled', function () {
    $customer = Customer::factory()->create();

    expect(app(OrderTimeline::class)->for(trackedOrder($customer, 'completed'))['status'])->toBe('delivered');

    $cancelled = app(OrderTimeline::class)->for(trackedOrder($customer, 'canceled'));

    expect($cancelled['status'])->toBe('canceled')
        ->and(collect($cancelled['steps'])->pluck('key')->all())->toBe(['received', 'canceled']);
});

it('shows the status and tracking on the website order page', function () {
    $customer = Customer::factory()->create();

    $order = trackedOrder($customer, 'processing');

    Shipment::factory()->create(['order_id' => $order->id, 'carrier_title' => 'Aramex', 'track_number' => 'ARX998877']);

    $this->actingAs($customer, 'customer')
        ->get(route('shop.customers.account.orders.view', $order->id))
        ->assertOk()
        ->assertSee(trans('shop::app.harbouredge.tracking.title'))
        ->assertSee(trans('shop::app.harbouredge.tracking.status.shipped'))
        ->assertSee('ARX998877');
});

it('gives the app the order with its status and tracking', function () {
    $customer = Customer::factory()->create();

    $order = trackedOrder($customer, 'processing');

    Shipment::factory()->create(['order_id' => $order->id, 'carrier_title' => 'Aramex', 'track_number' => 'ARX998877']);

    getJson('api/harbouredge/orders/'.$order->id, appHeaders($customer->createToken('app')->plainTextToken))
        ->assertOk()
        ->assertJsonPath('data.increment_id', $order->increment_id)
        ->assertJsonPath('data.status', 'shipped')
        ->assertJsonPath('data.shipments.0.track_number', 'ARX998877');
});

it('keeps other customers orders private in the app', function () {
    $order = trackedOrder(Customer::factory()->create());

    $other = Customer::factory()->create();

    getJson('api/harbouredge/orders/'.$order->id, appHeaders($other->createToken('app')->plainTextToken))
        ->assertNotFound();

    app('auth')->forgetGuards();

    getJson('api/harbouredge/orders/'.$order->id, appHeaders())
        ->assertUnauthorized();
});
