<?php

use Webkul\Core\Models\CoreConfig;
use Webkul\Sales\Models\Order;
use Webkul\Sales\Models\OrderPayment;
use Webkul\Shop\Tests\ShopTestCase;

uses(ShopTestCase::class);

/**
 * An order paid with the given payment method.
 */
function orderPaidWith(string $method): Order
{
    $order = Order::factory()->create(['increment_id' => '1001', 'grand_total' => 250, 'base_grand_total' => 250]);

    OrderPayment::factory()->create(['order_id' => $order->id, 'method' => $method]);

    return $order->refresh();
}

/**
 * Save the bank details the store shows for bank transfers.
 */
function setBankDetails(string $details): void
{
    CoreConfig::query()->updateOrCreate(
        ['code' => 'sales.payment_methods.moneytransfer.mailing_address', 'channel_code' => 'default'],
        ['value' => $details],
    );
}

it('shows the bank details and payment reference for a bank transfer order', function () {
    setBankDetails("Test Bank\nAccount: HarbourEdge Company");

    $html = view('harbouredge.engage.bank-details', ['order' => orderPaidWith('moneytransfer')])->render();

    expect($html)->toContain('Test Bank')
        ->toContain('HarbourEdge Company')
        ->toContain('#1001')
        ->toContain(trans('shop::app.harbouredge.bank-transfer.title'));
});

it('shows nothing for other payment methods', function () {
    setBankDetails('Test Bank');

    expect(trim(view('harbouredge.engage.bank-details', ['order' => orderPaidWith('cashondelivery')])->render()))->toBe('');
});

it('stops showing the bank details once the order is paid', function () {
    setBankDetails('Test Bank');

    $order = orderPaidWith('moneytransfer');

    $order->update(['status' => 'processing']);

    expect(trim(view('harbouredge.engage.bank-details', ['order' => $order->refresh()])->render()))->toBe('');
});

it('keeps each line of the bank details on its own line', function () {
    setBankDetails("Test Bank\nIBAN: SA00");

    expect(view('harbouredge.engage.bank-details', ['order' => orderPaidWith('moneytransfer')])->render())
        ->toContain('Test Bank<br />');
});

it('shows nothing until bank details are entered', function () {
    CoreConfig::query()->where('code', 'sales.payment_methods.moneytransfer.mailing_address')->delete();

    expect(trim(view('harbouredge.engage.bank-details', ['order' => orderPaidWith('moneytransfer')])->render()))->toBe('');
});

it('escapes what is typed into the bank details', function () {
    setBankDetails('<script>alert(1)</script>');

    expect(view('harbouredge.engage.bank-details', ['order' => orderPaidWith('moneytransfer')])->render())
        ->not->toContain('<script>alert(1)</script>');
});

it('shows the bank details on the order confirmation page', function () {
    setBankDetails('Test Bank');

    $order = orderPaidWith('moneytransfer');

    $this->withSession(['order_id' => $order->id])
        ->get(route('shop.checkout.onepage.success'))
        ->assertOk()
        ->assertSee('Test Bank')
        ->assertSee(trans('shop::app.harbouredge.bank-transfer.title'))
        ->assertDontSee('&lt;div', false);
});

it('gives the app the bank details', function () {
    setBankDetails("Test Bank\nIBAN: sample");

    $this->getJson('api/harbouredge/bank-details', appHeaders())
        ->assertOk()
        ->assertJsonPath('data.details', "Test Bank\nIBAN: sample");
});
