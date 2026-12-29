<?php

namespace App\Wallet;

use Webkul\Checkout\Facades\Cart;
use Webkul\Payment\Payment\Payment;

/**
 * Pay the whole order from store credit. Offered only to a signed-in customer whose balance
 * covers the cart, so the order is paid and invoiced the moment it is placed.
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
     * Shown only when the balance covers the cart total.
     */
    public function isAvailable()
    {
        if (! $this->getConfigData('active')) {
            return false;
        }

        $cart = Cart::getCart();

        if (! $cart?->customer_id || (float) $cart->base_grand_total <= 0) {
            return false;
        }

        return app(Wallet::class)->balance($cart->customer_id) + 0.001 >= (float) $cart->base_grand_total;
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

        return trans('shop::app.harbouredge.wallet.checkout-balance', ['balance' => core()->formatBasePrice($balance)]);
    }
}
