<?php

use App\Wallet\InsufficientBalance;
use App\Wallet\Wallet;
use App\Wallet\WalletOrderListener;
use App\Wallet\WalletTransaction;
use Webkul\Admin\Tests\AdminTestCase;
use Webkul\Customer\Models\Customer;
use Webkul\Sales\Models\Order;
use Webkul\Sales\Models\OrderPayment;
use Webkul\Sales\Models\Refund;

use function Pest\Laravel\get;
use function Pest\Laravel\post;

uses(AdminTestCase::class);

/**
 * A customer's order paid with the given method.
 */
function walletOrder(Customer $customer, float $total, string $method = 'wallet'): Order
{
    $currency = core()->getBaseCurrencyCode();

    $order = Order::factory()->create([
        'customer_id' => $customer->id,
        'customer_type' => $customer->getMorphClass(),
        'customer_email' => $customer->email,
        'is_guest' => 0,
        'grand_total' => $total,
        'base_grand_total' => $total,
        'base_currency_code' => $currency,
        'order_currency_code' => $currency,
        'channel_currency_code' => $currency,
    ]);

    OrderPayment::factory()->create(['order_id' => $order->id, 'method' => $method]);

    return $order->refresh();
}

it('keeps the balance as the sum of the ledger', function () {
    $customer = Customer::factory()->create();
    $wallet = app(Wallet::class);

    $wallet->credit($customer->id, 150, WalletTransaction::CREDIT, 'Welcome bonus');
    $wallet->debit($customer->id, 40.5, WalletTransaction::DEBIT, 'Correction');

    expect($wallet->balance($customer->id))->toBe(109.5)
        ->and($wallet->history($customer->id))->toHaveCount(2);
});

it('refuses to spend more than the balance', function () {
    $customer = Customer::factory()->create();

    app(Wallet::class)->credit($customer->id, 20, WalletTransaction::CREDIT);

    app(Wallet::class)->debit($customer->id, 20.01, WalletTransaction::DEBIT);
})->throws(InsufficientBalance::class);

it('charges a wallet order to the balance and returns its refund', function () {
    $customer = Customer::factory()->create();
    $wallet = app(Wallet::class);
    $wallet->credit($customer->id, 300, WalletTransaction::CREDIT);

    $order = walletOrder($customer, 115);

    app(WalletOrderListener::class)->placed($order);

    expect($wallet->balance($customer->id))->toBe(185.0)
        ->and($wallet->hasMovement($order->id, WalletTransaction::ORDER))->toBeTrue();

    $refund = Refund::factory()->create(['order_id' => $order->id, 'grand_total' => 115, 'base_grand_total' => 115]);

    app(WalletOrderListener::class)->refunded($refund);

    expect($wallet->balance($customer->id))->toBe(300.0);
});

it('stops a wallet order the balance does not cover', function () {
    $customer = Customer::factory()->create();

    app(Wallet::class)->credit($customer->id, 50, WalletTransaction::CREDIT);

    app(WalletOrderListener::class)->placed(walletOrder($customer, 115));
})->throws(InsufficientBalance::class);

it('leaves orders paid another way alone', function () {
    $customer = Customer::factory()->create();

    app(WalletOrderListener::class)->placed(walletOrder($customer, 115, 'moneytransfer'));

    expect(app(Wallet::class)->balance($customer->id))->toBe(0.0);
});

it('lets the admin add and deduct credit from the customer page', function () {
    $this->loginAsAdmin();

    $customer = Customer::factory()->create();

    get(route('admin.customers.customers.view', $customer->id))
        ->assertOk()
        ->assertSeeText(trans('admin::app.harbouredge.wallet.title'));

    post(route('admin.harbouredge.customers.wallet', $customer->id), ['action' => 'add', 'amount' => 200, 'reason' => 'Welcome bonus'])
        ->assertRedirect();

    post(route('admin.harbouredge.customers.wallet', $customer->id), ['action' => 'deduct', 'amount' => 500, 'reason' => 'Too much'])
        ->assertRedirect();

    post(route('admin.harbouredge.customers.wallet', $customer->id), ['action' => 'deduct', 'amount' => 50, 'reason' => 'Correction'])
        ->assertRedirect();

    expect(app(Wallet::class)->balance($customer->id))->toBe(150.0);
});

it('shows the wallet page to the signed-in customer', function () {
    $customer = Customer::factory()->create();

    app(Wallet::class)->credit($customer->id, 75, WalletTransaction::CREDIT, 'Welcome bonus');

    $this->actingAs($customer, 'customer');

    get(route('shop.customers.account.wallet.index'))
        ->assertOk()
        ->assertSeeText('Welcome bonus');
});
