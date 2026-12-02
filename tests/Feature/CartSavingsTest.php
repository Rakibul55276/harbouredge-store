<?php

use App\Checkout\CartSavings;
use Webkul\Shop\Tests\ShopTestCase;

use function Pest\Laravel\getJson;

uses(ShopTestCase::class);

/**
 * Put the cart's item on sale: the customer pays the given amount less than the regular price.
 */
function discountFirstItem($cart, float $off): object
{
    $item = $cart->items()->first();

    $paid = (float) $item->product->price - $off;

    $item->update(['price' => $paid, 'price_incl_tax' => $paid, 'base_price' => $paid, 'base_price_incl_tax' => $paid]);

    return $item->refresh();
}

it('works out the saving on a sale-priced item', function () {
    $cart = moyasarCart();

    $item = discountFirstItem($cart, 10);

    $savings = app(CartSavings::class)->forCart($cart->refresh());

    expect((array) $savings['items'])->toHaveKey($item->id)
        ->and($savings['items']->{$item->id}['saving'])->toEqual(20)
        ->and($savings['items']->{$item->id}['regular_price'])->toEqual(round((float) $item->product->price, 2))
        ->and($savings['total'])->toEqual(20);
});

it('reports no saving when items are at the regular price', function () {
    $savings = app(CartSavings::class)->forCart(moyasarCart());

    expect((array) $savings['items'])->toBe([])
        ->and($savings['total'])->toEqual(0);
});

it('answers the website cart and the app', function () {
    $cart = moyasarCart();

    discountFirstItem($cart, 5);

    cart()->setCart($cart->refresh());

    getJson(route('harbouredge.cart.savings'))
        ->assertOk()
        ->assertJsonPath('data.total', 10);

    getJson('api/harbouredge/cart/savings', appHeaders(cartToken($cart)))
        ->assertOk()
        ->assertJsonPath('data.total', 10);
});

it('shows the saving in the cart page markup', function () {
    moyasarCart();

    $this->get(route('shop.checkout.cart.index'))
        ->assertOk()
        ->assertSee('v-he-item-saving', false)
        ->assertSee('v-he-cart-saving', false);
});
