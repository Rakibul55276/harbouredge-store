<?php

namespace App\Shipping\Saudi;

use Webkul\Checkout\Facades\Cart;
use Webkul\Checkout\Models\CartShippingRate;
use Webkul\Shipping\Carriers\AbstractShipping;

/**
 * Free collection from the HarbourEdge warehouse.
 */
class PickupCarrier extends AbstractShipping
{
    /**
     * Carrier code.
     *
     * @var string
     */
    protected $code = 'hepickup';

    /**
     * Shipping method code.
     *
     * @var string
     */
    protected $method = 'hepickup_hepickup';

    /**
     * Pickup is offered for Saudi addresses only.
     */
    public function calculate()
    {
        if (! $this->isAvailable() || Cart::getCart()?->shipping_address?->country !== 'SA') {
            return false;
        }

        $rate = new CartShippingRate;

        $rate->carrier = $this->getCode();
        $rate->carrier_title = $this->getConfigData('title');
        $rate->method = $this->getMethod();
        $rate->method_title = $this->getConfigData('title');
        $rate->method_description = $this->getConfigData('description');
        $rate->price = 0;
        $rate->base_price = 0;

        return $rate;
    }
}
