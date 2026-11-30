<?php

use App\Payment\Moyasar\MoyasarController;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Webkul\Checkout\Models\Cart;
use Webkul\Checkout\Models\CartAddress;
use Webkul\Checkout\Models\CartItem;
use Webkul\Checkout\Models\CartPayment;
use Webkul\Checkout\Models\CartShippingRate;
use Webkul\Faker\Helpers\Product as ProductFaker;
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

/**
 * Build a guest cart with one product, addresses, free shipping and Moyasar selected.
 */
function moyasarCart(): Cart
{
    $product = (new ProductFaker([
        'attributes' => [5 => 'new', 26 => 'guest_checkout'],
        'attribute_value' => [
            'new' => ['boolean_value' => true],
            'guest_checkout' => ['boolean_value' => true],
        ],
    ]))->getSimpleProductFactory()->create();

    $cart = Cart::factory()->create(['shipping_method' => 'free_free']);

    $price = $product->price;

    CartItem::factory()->create([
        'cart_id' => $cart->id,
        'product_id' => $product->id,
        'sku' => $product->sku,
        'quantity' => 2,
        'name' => $product->name,
        'price' => $price,
        'price_incl_tax' => $price,
        'base_price' => $price,
        'base_price_incl_tax' => $price,
        'total' => $price * 2,
        'total_incl_tax' => $price * 2,
        'base_total' => $price * 2,
        'weight' => 1,
        'total_weight' => 2,
        'base_total_weight' => 2,
        'type' => $product->type,
        'additional' => ['product_id' => $product->id, 'quantity' => 2, 'is_buy_now' => '0'],
    ]);

    CartAddress::factory()->create(['cart_id' => $cart->id, 'address_type' => CartAddress::ADDRESS_TYPE_BILLING]);

    $shipping = CartAddress::factory()->create(['cart_id' => $cart->id, 'address_type' => CartAddress::ADDRESS_TYPE_SHIPPING]);

    CartPayment::factory()->create(['cart_id' => $cart->id, 'method' => 'moyasar', 'method_title' => 'Moyasar']);

    CartShippingRate::factory()->create([
        'carrier' => 'free',
        'carrier_title' => 'Free shipping',
        'method' => 'free_free',
        'method_title' => 'Free Shipping',
        'method_description' => 'Free Shipping',
        'cart_address_id' => $shipping->id,
        'cart_id' => $cart->id,
    ]);

    cart()->setCart($cart);

    cart()->collectTotals();

    return $cart->refresh();
}

/**
 * Fake Moyasar's fetch-payment endpoint.
 */
function fakeMoyasarPayment(Cart $cart, string $status = 'paid', ?int $amount = null, ?string $cartId = null): void
{
    Http::fake([
        'api.moyasar.com/v1/payments/pay_test_1' => Http::response([
            'id' => 'pay_test_1',
            'status' => $status,
            'amount' => $amount ?? (int) round($cart->grand_total * 100),
            'currency' => 'SAR',
            'metadata' => ['cart_id' => $cartId ?? (string) $cart->id],
            'source' => ['type' => 'creditcard', 'company' => 'mada', 'message' => $status === 'paid' ? 'APPROVED' : 'Insufficient funds'],
        ]),
        'api.moyasar.com/v1/payments/pay_test_1/refund' => Http::response(['id' => 'pay_test_1', 'status' => 'refunded']),
    ]);
}

it('sends the customer to the Moyasar payment page when the order is placed', function () {
    moyasarCart();

    postJson(route('shop.checkout.onepage.orders.store'))
        ->assertOk()
        ->assertJsonPath('data.redirect', true)
        ->assertJsonPath('data.redirect_url', route('moyasar.pay'));

    expect(Order::count())->toBe(0);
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
