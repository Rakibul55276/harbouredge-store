<?php

namespace App\Wallet;

use Webkul\Checkout\Facades\Cart;
use Webkul\Payment\Payment\Payment;

/**
 * Pay the whole order from store credit. Offered to every signed-in customer; the description shows the
 * balance and, when it is not enough, how much is missing, and the order is refused if it is short.
 */
class WalletPayment extends Payment
{
    /**
     * Payment method code.
     *
     * @var string
     */
    protected $code = 'wallet';

    /**
     * Shown to signed-in customers; guests have no wallet.
     */
    public function isAvailable()
    {
        return (bool) $this->getConfigData('active') && (bool) Cart::getCart()?->customer_id;
    }

    /**
     * The order is placed straight away, with no payment page.
     */
    public function getRedirectUrl() {}

    /**
     * The customer's balance, shown under the method at checkout.
     */
    public function getDescription()
    {
        $cart = Cart::getCart();

        $balance = $cart?->customer_id ? app(Wallet::class)->balance($cart->customer_id) : 0;

        $missing = round((float) ($cart?->base_grand_total ?? 0) - $balance, 2);

        if ($missing > 0) {
            return trans('shop::app.harbouredge.wallet.checkout-short-by', [
                'balance' => core()->formatBasePrice($balance),
                'missing' => core()->formatBasePrice($missing),
            ]);
        }

        return trans('shop::app.harbouredge.wallet.checkout-balance', ['balance' => core()->formatBasePrice($balance)]);
    }
}
