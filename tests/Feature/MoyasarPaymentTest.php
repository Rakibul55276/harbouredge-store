<?php

use App\Payment\Moyasar\MoyasarController;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Webkul\Sales\Models\Order;
use Webkul\Sales\Models\OrderTransaction;
use Webkul\Sales\Repositories\RefundRepository;
use Webkul\Shop\Tests\ShopTestCase;

use function Pest\Laravel\get;
use function Pest\Laravel\postJson;
use function Pest\Laravel\withSession;

uses(ShopTestCase::class);

beforeEach(function () {
    config([
        'payment_methods.moyasar.publishable_key' => 'pk_test_dummy',
        'payment_methods.moyasar.secret_key' => 'sk_test_dummy',
    ]);
});

it('sends the customer to the Moyasar payment page when the order is placed', function () {
    moyasarCart();

    $ordersBefore = Order::count();

    postJson(route('shop.checkout.onepage.orders.store'))
        ->assertOk()
        ->assertJsonPath('data.redirect', true)
        ->assertJsonPath('data.redirect_url', route('moyasar.pay'));

    expect(Order::count())->toBe($ordersBefore);
});

it('renders the payment form with the cart total in halalas', function () {
    $cart = moyasarCart();

    get(route('moyasar.pay'))
        ->assertOk()
        ->assertSee('cdn.moyasar.com/mpf/1.15.0/moyasar.js', false)
        ->assertSee('pk_test_dummy', false)
        ->assertSee('amount: '.(int) round($cart->grand_total * 100).',', false)
        ->assertDontSee('sk_test_dummy', false);
});

it('creates a paid, invoiced order after Moyasar confirms the payment', function () {
    $cart = moyasarCart();

    fakeMoyasarPayment($cart);

    withSession([MoyasarController::INTENT_KEY => $cart->id])
        ->get(route('moyasar.callback', ['id' => 'pay_test_1', 'status' => 'paid']))
        ->assertRedirect(route('shop.checkout.onepage.success'));

    $order = Order::where('cart_id', $cart->id)->firstOrFail();

    expect($order->status)->toBe('processing')
        ->and($order->invoices()->count())->toBe(1)
        ->and(OrderTransaction::where('order_id', $order->id)->value('transaction_id'))->toBe('pay_test_1');

    Http::assertSent(fn (Request $request) => $request->url() === 'https://api.moyasar.com/v1/payments/pay_test_1'
        && $request->hasHeader('Authorization', 'Basic '.base64_encode('sk_test_dummy:')));
});

it('does not create an order when the payment failed', function () {
    $cart = moyasarCart();

    fakeMoyasarPayment($cart, 'failed');

    withSession([MoyasarController::INTENT_KEY => $cart->id])
        ->get(route('moyasar.callback', ['id' => 'pay_test_1']))
        ->assertRedirect(route('moyasar.pay'))
        ->assertSessionHas('error', 'Insufficient funds');

    expect(Order::where('cart_id', $cart->id)->exists())->toBeFalse();
});

it('rejects a paid payment whose amount does not match the cart', function () {
    $cart = moyasarCart();

    fakeMoyasarPayment($cart, 'paid', 100);

    withSession([MoyasarController::INTENT_KEY => $cart->id])
        ->get(route('moyasar.callback', ['id' => 'pay_test_1']))
        ->assertRedirect(route('shop.checkout.cart.index'));

    expect(Order::where('cart_id', $cart->id)->exists())->toBeFalse();
});

it('rejects a paid payment made for another cart', function () {
    $cart = moyasarCart();

    fakeMoyasarPayment($cart, 'paid', null, '999999');

    withSession([MoyasarController::INTENT_KEY => $cart->id])
        ->get(route('moyasar.callback', ['id' => 'pay_test_1']))
        ->assertRedirect(route('shop.checkout.cart.index'));

    expect(Order::where('cart_id', $cart->id)->exists())->toBeFalse();
});

it('does not create a second order when the callback is opened twice', function () {
    $cart = moyasarCart();

    fakeMoyasarPayment($cart);

    withSession([MoyasarController::INTENT_KEY => $cart->id])->get(route('moyasar.callback', ['id' => 'pay_test_1']));

    withSession([MoyasarController::INTENT_KEY => $cart->id])
        ->get(route('moyasar.callback', ['id' => 'pay_test_1']))
        ->assertRedirect(route('shop.checkout.onepage.success'));

    expect(Order::where('cart_id', $cart->id)->count())->toBe(1);
});

it('sends admin refunds to Moyasar', function () {
    $cart = moyasarCart();

    fakeMoyasarPayment($cart);

    withSession([MoyasarController::INTENT_KEY => $cart->id])->get(route('moyasar.callback', ['id' => 'pay_test_1']));

    $order = Order::where('cart_id', $cart->id)->firstOrFail();

    $item = $order->items()->first();

    app(RefundRepository::class)->create([
        'order_id' => $order->id,
        'refund' => [
            'items' => [$item->id => 1],
            'shipping' => 0,
            'adjustment_refund' => 0,
            'adjustment_fee' => 0,
        ],
    ]);

    Http::assertSent(fn (Request $request) => $request->url() === 'https://api.moyasar.com/v1/payments/pay_test_1/refund'
        && $request['amount'] > 0);
});
