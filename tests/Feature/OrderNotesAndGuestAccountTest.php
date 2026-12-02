<?php

use App\Checkout\GuestAccountController;
use App\Checkout\OrderNotes;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Webkul\Customer\Models\Customer;
use Webkul\Sales\Models\Order;
use Webkul\Sales\Models\OrderPayment;
use Webkul\Shop\Tests\ShopTestCase;

use function Pest\Laravel\postJson;

uses(ShopTestCase::class);

/**
 * An order created from the given cart, with a payment as real orders have.
 */
function orderFromCart(int $cartId): Order
{
    Mail::fake();

    $order = Order::factory()->create([
        'cart_id' => $cartId,
        'customer_email' => 'buyer@example.com',
        'base_currency_code' => core()->getBaseCurrencyCode(),
        'order_currency_code' => core()->getBaseCurrencyCode(),
        'channel_currency_code' => core()->getBaseCurrencyCode(),
    ]);

    OrderPayment::factory()->create(['order_id' => $order->id, 'method' => 'moneytransfer']);

    return $order->refresh();
}

it('saves the website checkout note and puts it on the order', function () {
    $cart = moyasarCart();

    cart()->setCart($cart);

    postJson(route('harbouredge.checkout.note'), ['note' => 'Deliver after 4pm, ask for Ahmed'])
        ->assertOk()
        ->assertJsonPath('data.note', 'Deliver after 4pm, ask for Ahmed');

    $order = orderFromCart($cart->id);

    Event::dispatch('checkout.order.save.after', $order);

    expect(app(OrderNotes::class)->forOrder($order->refresh()))->toBe('Deliver after 4pm, ask for Ahmed')
        ->and(app(OrderNotes::class)->forCart($cart->id))->toBeNull();
});

it('saves the app checkout note from the cart token', function () {
    $cart = moyasarCart();

    postJson('api/harbouredge/checkout/note', ['note' => 'Need SASO certificate copy'], appHeaders(cartToken($cart)))
        ->assertOk();

    expect(app(OrderNotes::class)->forCart($cart->id))->toBe('Need SASO certificate copy');
});

it('rejects a note that is too long and forgets an emptied note', function () {
    $cart = moyasarCart();

    cart()->setCart($cart);

    postJson(route('harbouredge.checkout.note'), ['note' => str_repeat('a', OrderNotes::MAX_LENGTH + 1)])
        ->assertUnprocessable();

    postJson(route('harbouredge.checkout.note'), ['note' => 'Call first'])->assertOk();

    postJson(route('harbouredge.checkout.note'), ['note' => ''])->assertOk();

    expect(app(OrderNotes::class)->forCart($cart->id))->toBeNull();
});

it('adds nothing to an order placed without a note', function () {
    $order = orderFromCart(moyasarCart()->id);

    Event::dispatch('checkout.order.save.after', $order);

    expect($order->refresh()->comments)->toHaveCount(0);
});

it('opens sign-up filled with the guest order details', function () {
    $order = Order::factory()->create([
        'is_guest' => 1,
        'customer_id' => null,
        'customer_email' => 'buyer@example.com',
        'customer_first_name' => 'Sara',
        'customer_last_name' => 'Ali',
    ]);

    $this->get(GuestAccountController::linkFor($order->id))
        ->assertRedirect(route('shop.customers.register.index'))
        ->assertSessionHas(GuestAccountController::SESSION_KEY, $order->id)
        ->assertSessionHasInput('email', 'buyer@example.com');
});

it('refuses a guest account link that was changed', function () {
    $order = Order::factory()->create(['is_guest' => 1, 'customer_id' => null]);

    $this->get(str_replace('order='.$order->id, 'order='.($order->id + 1), GuestAccountController::linkFor($order->id)))
        ->assertForbidden();
});

it('moves the guest order into the new account with the same email', function () {
    $order = Order::factory()->create(['is_guest' => 1, 'customer_id' => null, 'customer_email' => 'Buyer@Example.com']);

    session()->put(GuestAccountController::SESSION_KEY, $order->id);

    $customer = Customer::factory()->create(['email' => 'buyer@example.com']);

    app(GuestAccountController::class)->attach($customer);

    expect($order->refresh())
        ->is_guest->toBe(0)
        ->customer_id->toBe($customer->id);
});

it('leaves the guest order alone when the account email differs', function () {
    $order = Order::factory()->create(['is_guest' => 1, 'customer_id' => null, 'customer_email' => 'buyer@example.com']);

    session()->put(GuestAccountController::SESSION_KEY, $order->id);

    app(GuestAccountController::class)->attach(Customer::factory()->create(['email' => 'someone-else@example.com']));

    expect($order->refresh())->is_guest->toBe(1)->customer_id->toBeNull();
});

it('offers an account on the confirmation page of a guest order only', function () {
    $guest = Order::factory()->create(['is_guest' => 1, 'customer_id' => null]);

    $this->withSession(['order_id' => $guest->id])
        ->get(route('shop.checkout.onepage.success'))
        ->assertOk()
        ->assertSee(trans('shop::app.harbouredge.guest-account.button'));

    $customer = Customer::factory()->create();

    $member = Order::factory()->create(['is_guest' => 0, 'customer_id' => $customer->id]);

    $this->withSession(['order_id' => $member->id])
        ->get(route('shop.checkout.onepage.success'))
        ->assertOk()
        ->assertDontSee(trans('shop::app.harbouredge.guest-account.button'));
});

it('shows customers their own note on the order page', function () {
    $customer = Customer::factory()->create();

    $cart = moyasarCart();

    app(OrderNotes::class)->rememberForCart($cart->id, 'Leave at gate 3');

    $order = orderFromCart($cart->id);

    $order->update(['customer_id' => $customer->id, 'customer_type' => $customer->getMorphClass(), 'is_guest' => 0]);

    app(OrderNotes::class)->attachToOrder($order->refresh());

    $this->actingAs($customer, 'customer')
        ->get(route('shop.customers.account.orders.view', $order->id))
        ->assertOk()
        ->assertSee('Leave at gate 3')
        ->assertSee(trans('shop::app.harbouredge.order-note.yours'));
});
