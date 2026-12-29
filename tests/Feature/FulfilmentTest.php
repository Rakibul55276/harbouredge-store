<?php

use App\Orders\Deliveries;
use App\Orders\OrderTimeline;
use Webkul\Admin\Tests\AdminTestCase;
use Webkul\Customer\Models\Customer;
use Webkul\Sales\Models\Invoice;
use Webkul\Sales\Models\Order;
use Webkul\Sales\Models\OrderPayment;
use Webkul\Sales\Models\Shipment;

use function Pest\Laravel\get;
use function Pest\Laravel\post;

uses(AdminTestCase::class);

/**
 * A customer's paid order in the given status, shipped when asked.
 */
function fulfilmentOrder(string $status = 'processing', bool $shipped = false): Order
{
    $customer = Customer::factory()->create();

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

    Invoice::factory()->create(['order_id' => $order->id, 'state' => 'paid']);

    if ($shipped) {
        Shipment::factory()->create(['order_id' => $order->id, 'carrier_title' => 'SMSA Express', 'track_number' => 'SMSA1']);
    }

    return $order->refresh();
}

it('keeps a paid and shipped order as shipped until it is marked delivered', function () {
    $order = fulfilmentOrder('completed', shipped: true);

    expect(app(OrderTimeline::class)->for($order)['status'])->toBe('shipped');

    app(Deliveries::class)->markDelivered($order, 'Gate security');

    $timeline = app(OrderTimeline::class)->for($order->refresh());

    expect($timeline['status'])->toBe('delivered')
        ->and($timeline['steps'][3]['done'])->toBeTrue()
        ->and($timeline['steps'][3]['date'])->not->toBeNull();
});

it('records the delivery once', function () {
    $order = fulfilmentOrder('completed', shipped: true);

    app(Deliveries::class)->markDelivered($order);
    app(Deliveries::class)->markDelivered($order->refresh());

    expect($order->refresh()->comments->filter(fn ($c) => str_starts_with($c->comment, Deliveries::PREFIX)))->toHaveCount(1);
});

it('lets the admin mark a shipped order delivered from the order page', function () {
    $this->loginAsAdmin();

    $order = fulfilmentOrder('completed', shipped: true);

    get(route('admin.sales.orders.view', $order->id))
        ->assertOk()
        ->assertSeeText(trans('admin::app.harbouredge.fulfilment.mark-delivered'));

    post(route('admin.harbouredge.orders.delivered', $order->id), ['note' => 'Site office'])
        ->assertRedirect();

    expect(app(Deliveries::class)->deliveredAt($order->refresh()))->not->toBeNull();
});

it('refuses to mark an order delivered before it ships', function () {
    $this->loginAsAdmin();

    $order = fulfilmentOrder('processing');

    post(route('admin.harbouredge.orders.delivered', $order->id))->assertRedirect();

    expect(app(Deliveries::class)->deliveredAt($order->refresh()))->toBeNull();
});
