<?php

namespace App\Shipping\Saudi;

use Webkul\Checkout\Facades\Cart;
use Webkul\Checkout\Models\CartShippingRate;
use Webkul\Shipping\Carriers\AbstractShipping;

/**
 * Delivery within Saudi Arabia, priced by the region of the shipping address.
 *
 * Returns no rate for addresses outside Saudi Arabia or without a known region, so checkout
 * cannot continue with an address the store does not deliver to.
 */
class DeliveryCarrier extends AbstractShipping
{
    /**
     * Carrier code.
     *
     * @var string
     */
    protected $code = 'hedelivery';

    /**
     * Shipping method code.
     *
     * @var string
     */
    protected $method = 'hedelivery_hedelivery';

    /**
     * Calculate the delivery rate for the cart.
     */
    public function calculate()
    {
        if (! $this->isAvailable()) {
            return false;
        }

        $cart = Cart::getCart();

        $address = $cart?->shipping_address;

        if (! $address || $address->country !== 'SA' || ! in_array($address->state, SaudiRegions::codes(), true)) {
            return false;
        }

        $quote = app(ShippingZones::class)->quote($address->state, (float) ($cart->sub_total_incl_tax ?? $cart->sub_total));

        $rate = new CartShippingRate;

        $rate->carrier = $this->getCode();
        $rate->carrier_title = $this->getConfigData('title');
        $rate->method = $this->getMethod();
        $rate->method_title = $this->getConfigData('title');
        $rate->method_description = trans('shop::app.harbouredge.shipping.delivery-description', [
            'region' => SaudiRegions::name($address->state),
            'days' => $quote['days'],
        ]);
        $rate->price = core()->convertPrice($quote['rate']);
        $rate->base_price = $quote['rate'];

        return $rate;
    }
}
