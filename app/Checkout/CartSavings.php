<?php

namespace App\Checkout;

use Webkul\Checkout\Contracts\Cart;
use Webkul\Tax\Facades\Tax;

/**
 * Works out what a customer saves on sale-priced items in their cart.
 *
 * The cart only stores the price paid, so the regular price comes from the product (for a configurable
 * product, from the option chosen). Product prices are entered with or without VAT depending on the tax
 * settings, so the paid price compared against them follows the same setting.
 */
class CartSavings
{
    /**
     * Savings per cart item and for the whole cart.
     *
     * @return array<string, mixed>
     */
    public function forCart(?Cart $cart): array
    {
        $items = [];

        $total = 0.0;

        $inclusive = Tax::isInclusiveTaxProductPrices();

        foreach ($cart?->items ?? [] as $item) {
            $product = $item->child?->product ?? $item->product;

            $regular = (float) ($product?->price ?? 0);

            $paid = (float) ($inclusive ? $item->price_incl_tax : $item->price);

            if ($regular - $paid < 0.01) {
                continue;
            }

            $saving = ($regular - $paid) * $item->quantity;

            $total += $saving;

            $items[$item->id] = [
                'regular_price' => round($regular, 2),
                'formatted_regular_price' => core()->formatPrice(core()->convertPrice($regular)),
                'saving' => round($saving, 2),
                'formatted_saving' => core()->formatPrice(core()->convertPrice($saving)),
                'percent' => (int) round(($regular - $paid) / $regular * 100),
            ];
        }

        return [
            'items' => (object) $items,
            'total' => round($total, 2),
            'formatted_total' => core()->formatPrice(core()->convertPrice($total)),
        ];
    }
}
