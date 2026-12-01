<?php

use App\Shipping\Saudi\ShippingZones;
use Webkul\Checkout\Models\Cart;
use Webkul\Checkout\Models\CartItem;
use Webkul\Faker\Helpers\Product as ProductFaker;
use Webkul\Product\Models\Product;
use Webkul\Shop\Tests\ShopTestCase;

use function Pest\Laravel\get;
use function Pest\Laravel\getJson;

uses(ShopTestCase::class);

/**
 * A simple product that can be viewed on the storefront.
 */
function engagementProduct(): Product
{
    return (new ProductFaker([
        'attributes' => [26 => 'guest_checkout'],
        'attribute_value' => ['guest_checkout' => ['boolean_value' => true]],
    ]))->getSimpleProductFactory()->create();
}

/**
 * Give a product the stock the storefront reads for the current channel.
 */
function setEngagementStock(Product $product, int $qty): void
{
    $product->inventory_indices()->updateOrCreate(
        ['channel_id' => core()->getCurrentChannel()->id],
        ['qty' => $qty],
    );

    $product->unsetRelation('inventory_indices');
}

/**
 * Guest cart holding one product at the given price.
 */
function engagementCart(float $price): Cart
{
    $product = engagementProduct();

    $cart = Cart::factory()->create();

    CartItem::factory()->create([
        'cart_id' => $cart->id,
        'product_id' => $product->id,
        'sku' => $product->sku,
        'quantity' => 1,
        'name' => $product->name,
        'price' => $price,
        'price_incl_tax' => $price,
        'base_price' => $price,
        'base_price_incl_tax' => $price,
        'total' => $price,
        'total_incl_tax' => $price,
        'base_total' => $price,
        'weight' => 1,
        'total_weight' => 1,
        'base_total_weight' => 1,
        'type' => 'simple',
        'additional' => ['product_id' => $product->id, 'quantity' => 1, 'is_buy_now' => '0'],
    ]);

    cart()->setCart($cart);

    cart()->collectTotals();

    return $cart->refresh();
}

it('works out how far a cart is from free delivery', function () {
    config(['carriers.hedelivery.free_threshold' => 500]);

    $zones = app(ShippingZones::class);

    expect($zones->freeDeliveryProgress(125))->toMatchArray(['enabled' => true, 'reached' => false, 'percent' => 25])
        ->and($zones->freeDeliveryProgress(125)['formatted_remaining'])->toContain('375')
        ->and($zones->freeDeliveryProgress(500))->toMatchArray(['reached' => true, 'percent' => 100])
        ->and($zones->freeDeliveryProgress(900))->toMatchArray(['reached' => true, 'percent' => 100]);
});

it('turns the free delivery bar off when there is no threshold', function () {
    config(['carriers.hedelivery.free_threshold' => 0]);

    expect(app(ShippingZones::class)->freeDeliveryProgress(250))->toMatchArray(['enabled' => false, 'reached' => false, 'percent' => 0]);
});

it('sends the cart progress with the delivery quotes', function () {
    $cart = engagementCart(100);

    $subtotal = (float) ($cart->sub_total_incl_tax ?: $cart->sub_total);

    config(['carriers.hedelivery.free_threshold' => $subtotal * 4]);

    getJson(route('harbouredge.location.quotes'))
        ->assertOk()
        ->assertJsonPath('free_delivery.enabled', true)
        ->assertJsonPath('free_delivery.reached', false)
        ->assertJsonPath('free_delivery.percent', 25)
        ->assertJsonStructure(['data', 'free_delivery' => ['formatted_remaining', 'formatted_threshold']]);
});

it('shows the WhatsApp button and recently viewed list on a product page', function () {
    $product = engagementProduct();

    get(route('shop.product_or_category.index', $product->url_key))
        ->assertOk()
        ->assertSee('id="he-whatsapp"', false)
        ->assertSee('https://wa.me/966572753118', false)
        ->assertSee('v-recently-viewed', false)
        ->assertSee(trans('shop::app.harbouredge.engage.whatsapp.button'));
});

it('warns when only a few units are left', function () {
    config(['harbouredge.low_stock_threshold' => 10]);

    $product = engagementProduct();

    setEngagementStock($product, 3);

    get(route('shop.product_or_category.index', $product->url_key))
        ->assertOk()
        ->assertSee(trans('shop::app.harbouredge.engage.stock.low', ['qty' => 3]));
});

it('stays quiet when stock is healthy', function () {
    config(['harbouredge.low_stock_threshold' => 10]);

    $product = engagementProduct();

    setEngagementStock($product, 50);

    get(route('shop.product_or_category.index', $product->url_key))
        ->assertOk()
        ->assertDontSee(trans('shop::app.harbouredge.engage.stock.low', ['qty' => 50]));
});

it('hides the WhatsApp button when no number is set', function () {
    config(['harbouredge.whatsapp' => '']);

    get(route('shop.home.index'))
        ->assertOk()
        ->assertDontSee('id="he-whatsapp"', false);
});
