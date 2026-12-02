<?php

use Illuminate\Support\Facades\DB;
use Webkul\Customer\Models\Customer;
use Webkul\Customer\Models\CustomerProxy;
use Webkul\Sales\Models\Order;
use Webkul\Shop\Tests\ShopTestCase;

use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;

uses(ShopTestCase::class);

beforeEach(function () {
    config([
        'payment_methods.moyasar.publishable_key' => 'pk_test_dummy',
        'payment_methods.moyasar.secret_key' => 'sk_test_dummy',
    ]);
});

it('keeps the admin API and GraphQL switched off', function (string $path) {
    getJson($path)->assertNotFound();

    postJson($path, [])->assertNotFound();
})->with(['/api/admin', '/api/admin/graphql', '/api/admin/products', '/api/graphql', '/api/graphiql']);

it('requires the storefront key on HarbourEdge API routes', function () {
    getJson('/api/harbouredge/moyasar/checkout', ['Accept' => 'application/json'])
        ->assertUnauthorized()
        ->assertJsonPath('header_name', 'X-STOREFRONT-KEY');

    getJson('/api/harbouredge/quotes', ['Accept' => 'application/json'])->assertUnauthorized();
});

it('rejects checkout addresses outside Saudi rules', function () {
    $token = cartToken(moyasarCart());

    postJson('/api/shop/checkout-addresses', [
        'billingFirstName' => 'Ali',
        'billingLastName' => 'Saleh',
        'billingEmail' => 'ali@example.com',
        'billingAddress' => 'Street 1',
        'billingCountry' => 'AE',
        'billingState' => 'Dubai',
        'billingCity' => 'Dubai',
        'billingPostcode' => '123',
        'billingPhoneNumber' => '0501234',
        'useForShipping' => true,
    ], appHeaders($token))
        ->assertStatus(422)
        ->assertJsonValidationErrors(['billingCountry', 'billingState', 'billingPostcode', 'billingPhoneNumber']);
});

it('requires a separate valid shipping address when it differs from billing', function () {
    $token = cartToken(moyasarCart());

    postJson('/api/shop/checkout-addresses', [
        'billingCountry' => 'SA',
        'billingState' => 'Eastern Province',
        'billingPostcode' => '35514',
        'billingPhoneNumber' => '0572630756',
        'useForShipping' => false,
        'shippingCountry' => 'SA',
        'shippingState' => 'Nowhere',
        'shippingPostcode' => '35514',
        'shippingPhoneNumber' => '0572630756',
    ], appHeaders($token))
        ->assertStatus(422)
        ->assertJsonValidationErrors(['shippingState']);
});

it('gives the app the Moyasar SDK settings for the cart', function () {
    $cart = moyasarCart();

    getJson('/api/harbouredge/moyasar/checkout', appHeaders(cartToken($cart)))
        ->assertOk()
        ->assertJsonPath('data.publishable_key', 'pk_test_dummy')
        ->assertJsonPath('data.amount', (int) round($cart->grand_total * 100))
        ->assertJsonPath('data.currency', 'SAR')
        ->assertJsonPath('data.metadata.cart_id', (string) $cart->id)
        ->assertJsonPath('data.callback_url', route('moyasar.app-return'));
});

it('asks for a cart token before giving payment settings', function () {
    getJson('/api/harbouredge/moyasar/checkout', appHeaders())->assertUnauthorized();

    getJson('/api/harbouredge/moyasar/checkout', appHeaders('not-a-real-token'))->assertNotFound();
});

it('creates a paid, invoiced order when the app confirms a paid payment', function () {
    $cart = moyasarCart();

    fakeMoyasarPayment($cart);

    postJson('/api/harbouredge/moyasar/confirm', ['payment_id' => 'pay_test_1'], appHeaders(cartToken($cart)))
        ->assertCreated()
        ->assertJsonPath('data.status', 'processing');

    $order = Order::where('cart_id', $cart->id)->firstOrFail();

    expect($order->invoices)->toHaveCount(1)
        ->and($order->transactions->first()->transaction_id)->toBe('pay_test_1')
        ->and($cart->refresh()->is_active)->toBeFalsy();
});

it('answers a repeated confirm with the same order', function () {
    $cart = moyasarCart();

    fakeMoyasarPayment($cart);

    $token = cartToken($cart);

    $first = postJson('/api/harbouredge/moyasar/confirm', ['payment_id' => 'pay_test_1'], appHeaders($token))->assertCreated();

    postJson('/api/harbouredge/moyasar/confirm', ['payment_id' => 'pay_test_1'], appHeaders($token))
        ->assertOk()
        ->assertJsonPath('data.order_id', $first->json('data.order_id'));

    expect(Order::where('cart_id', $cart->id)->count())->toBe(1);
});

it('does not create an order for a declined payment', function () {
    $cart = moyasarCart();

    fakeMoyasarPayment($cart, 'failed');

    postJson('/api/harbouredge/moyasar/confirm', ['payment_id' => 'pay_test_1'], appHeaders(cartToken($cart)))
        ->assertStatus(402)
        ->assertJsonPath('message', 'Insufficient funds');

    expect(Order::where('cart_id', $cart->id)->exists())->toBeFalse();
});

it('does not create an order when the payment is for another amount', function () {
    $cart = moyasarCart();

    fakeMoyasarPayment($cart, 'paid', 100);

    postJson('/api/harbouredge/moyasar/confirm', ['payment_id' => 'pay_test_1'], appHeaders(cartToken($cart)))
        ->assertStatus(409);

    expect(Order::where('cart_id', $cart->id)->exists())->toBeFalse();
});

it('rejects a malformed payment id', function () {
    postJson('/api/harbouredge/moyasar/confirm', ['payment_id' => 'x y'], appHeaders('anything'))
        ->assertStatus(422);
});

it('asks customers to sign in before requesting a quote', function () {
    postJson('/api/harbouredge/quotes', ['name' => 'Site A', 'description' => 'Boots'], appHeaders())
        ->assertUnauthorized();
});

it('only lets company accounts request quotes', function () {
    $customer = Customer::factory()->create();

    $token = $customer->createToken('app')->plainTextToken;

    postJson('/api/harbouredge/quotes', ['name' => 'Site A', 'description' => 'Boots'], appHeaders($token))
        ->assertForbidden();

    getJson('/api/harbouredge/quotes', appHeaders($token))
        ->assertOk()
        ->assertJsonPath('meta.total', 0);
});

it('turns a company customer cart into a quote', function () {
    $company = Customer::factory()->create();

    $customer = Customer::factory()->create();

    DB::table('customers')->where('id', $company->id)->update(['type' => 'company']);

    DB::table('b2b_customer_companies')->insert(['customer_id' => $customer->id, 'company_id' => $company->id]);

    $cart = moyasarCart();

    $cart->update(['customer_id' => $customer->id, 'is_guest' => 0]);

    config(['b2b.quotes.settings.minimum_amount' => 0]);

    $token = $customer->createToken('app')->plainTextToken;

    postJson('/api/harbouredge/quotes', ['name' => 'Site A', 'description' => '50 pairs of boots for site A'], appHeaders($token))
        ->assertCreated()
        ->assertJsonPath('data.name', 'Site A')
        ->assertJsonPath('data.status', 'open');

    getJson('/api/harbouredge/quotes', appHeaders($token))
        ->assertOk()
        ->assertJsonPath('meta.total', 1);
});

it('returns an empty cart after the app removes the last item', function () {
    $cart = moyasarCart();

    $token = cartToken($cart);

    $item = $cart->items()->first();

    postJson('api/shop/remove-cart-item', ['cartItemId' => $item->id], appHeaders($token))
        ->assertSuccessful()
        ->assertJsonPath('itemsCount', 0);

    postJson('api/shop/cart', [], appHeaders($token))
        ->assertOk()
        ->assertJsonPath('id', $cart->id)
        ->assertJsonPath('itemsCount', 0)
        ->assertJsonPath('items', []);
});

it('still returns a cart with items in full', function () {
    $cart = moyasarCart();

    postJson('api/shop/cart', [], appHeaders(cartToken($cart)))
        ->assertSuccessful()
        ->assertJsonPath('id', $cart->id)
        ->assertJsonCount(1, 'items');
});

it('lists the orders of a signed-in customer in the app', function () {
    $customer = Customer::factory()->create();

    $order = Order::factory()->create([
        'customer_id' => $customer->id,
        'customer_type' => (new (CustomerProxy::modelClass()))->getMorphClass(),
        'customer_email' => $customer->email,
        'is_guest' => 0,
    ]);

    Order::factory()->create(['customer_id' => null, 'customer_type' => null, 'is_guest' => 1]);

    $response = getJson('api/shop/customer-orders?page=1&per_page=20', appHeaders($customer->createToken('app')->plainTextToken))
        ->assertOk();

    expect(collect($response->json())->pluck('id')->all())->toBe([$order->id]);
});
