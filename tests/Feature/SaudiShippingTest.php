<?php

use App\Shipping\Saudi\SaudiAddressRules;
use App\Shipping\Saudi\ShippingZones;
use Illuminate\Support\Facades\Http;
use Webkul\Checkout\Models\Cart;
use Webkul\Checkout\Models\CartItem;
use Webkul\Faker\Helpers\Product as ProductFaker;
use Webkul\Shop\Tests\ShopTestCase;

use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;

uses(ShopTestCase::class);

/**
 * Guest cart with one product of the given price and quantity.
 */
function shippingCart(float $price = 100, int $qty = 1): Cart
{
    $product = (new ProductFaker([
        'attributes' => [26 => 'guest_checkout'],
        'attribute_value' => ['guest_checkout' => ['boolean_value' => true]],
    ]))->getSimpleProductFactory()->create();

    $cart = Cart::factory()->create();

    CartItem::factory()->create([
        'cart_id' => $cart->id,
        'product_id' => $product->id,
        'sku' => $product->sku,
        'quantity' => $qty,
        'name' => $product->name,
        'price' => $price,
        'price_incl_tax' => $price,
        'base_price' => $price,
        'base_price_incl_tax' => $price,
        'total' => $price * $qty,
        'total_incl_tax' => $price * $qty,
        'base_total' => $price * $qty,
        'weight' => 1,
        'total_weight' => $qty,
        'base_total_weight' => $qty,
        'type' => 'simple',
        'additional' => ['product_id' => $product->id, 'quantity' => $qty, 'is_buy_now' => '0'],
    ]);

    cart()->setCart($cart);

    cart()->collectTotals();

    return $cart->refresh();
}

/**
 * A valid Saudi billing address used for shipping.
 *
 * @return array<string, mixed>
 */
function saudiAddress(array $overrides = []): array
{
    return array_merge([
        'first_name' => 'Ahmed',
        'last_name' => 'Ali',
        'email' => 'ahmed@example.com',
        'address' => ['Building 7830, Al Usul St'],
        'country' => 'SA',
        'state' => 'Eastern Province',
        'city' => 'Jubail',
        'postcode' => '35514',
        'phone' => '0512345678',
        'use_for_shipping' => true,
    ], $overrides);
}

/**
 * Shipping methods offered after saving the address.
 *
 * @return array<string, mixed>
 */
function ratesFor(array $address): array
{
    return postJson(route('shop.checkout.onepage.addresses.store'), ['billing' => $address])
        ->assertOk()
        ->json('data.shippingMethods');
}

it('prices delivery by Saudi region zone', function () {
    config(['carriers.hedelivery.free_threshold' => 500]);

    $zones = app(ShippingZones::class);

    expect($zones->quote('Eastern Province', 100))->toMatchArray(['zone' => 'a', 'rate' => 20.0, 'days' => '1-2', 'free' => false])
        ->and($zones->quote('Riyadh', 100))->toMatchArray(['zone' => 'b', 'rate' => 35.0])
        ->and($zones->quote('Makkah', 100))->toMatchArray(['zone' => 'b', 'rate' => 35.0])
        ->and($zones->quote('Jazan', 100))->toMatchArray(['zone' => 'c', 'rate' => 50.0, 'days' => '3-6']);
});

it('gives free delivery from the threshold', function () {
    config(['carriers.hedelivery.free_threshold' => 500]);

    $zones = app(ShippingZones::class);

    expect($zones->quote('Asir', 499.99)['free'])->toBeFalse()
        ->and($zones->quote('Asir', 500))->toMatchArray(['free' => true, 'rate' => 0.0]);
});

it('offers region delivery and warehouse pickup for a Saudi address', function () {
    config(['carriers.hedelivery.free_threshold' => 0]);

    shippingCart(100);

    $rates = ratesFor(saudiAddress());

    expect($rates)->toHaveKeys(['hedelivery', 'hepickup'])
        ->not->toHaveKey('flatrate')
        ->not->toHaveKey('free')
        ->and((float) $rates['hedelivery']['rates'][0]['base_price'])->toBe(20.0)
        ->and((float) $rates['hepickup']['rates'][0]['base_price'])->toBe(0.0);
});

it('charges the Riyadh rate for a Riyadh address', function () {
    config(['carriers.hedelivery.free_threshold' => 0]);

    shippingCart(100);

    $rates = ratesFor(saudiAddress(['state' => 'Riyadh', 'city' => 'Riyadh', 'postcode' => '12271']));

    expect((float) $rates['hedelivery']['rates'][0]['base_price'])->toBe(35.0);
});

it('delivers free when the cart is above the threshold', function () {
    config(['carriers.hedelivery.free_threshold' => 1]);

    shippingCart(300, 2);

    $rates = ratesFor(saudiAddress(['state' => 'Najran', 'city' => 'Najran', 'postcode' => '66251']));

    expect((float) $rates['hedelivery']['rates'][0]['base_price'])->toBe(0.0);
});

it('rejects addresses outside Saudi Arabia', function () {
    shippingCart();

    postJson(route('shop.checkout.onepage.addresses.store'), ['billing' => saudiAddress(['country' => 'AE', 'state' => 'Dubai'])])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['billing.country']);
});

it('rejects unknown regions, bad postcodes and non-Saudi phone numbers', function () {
    shippingCart();

    postJson(route('shop.checkout.onepage.addresses.store'), ['billing' => saudiAddress([
        'state' => 'Somewhere',
        'postcode' => '123',
        'phone' => '+44 7700 900123',
    ])])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['billing.state', 'billing.postcode', 'billing.phone']);
});

it('accepts Saudi phone numbers in common formats', function (string $phone) {
    expect(preg_match(SaudiAddressRules::PHONE_PATTERN, SaudiAddressRules::normalisePhone($phone)))->toBe(1);
})->with(['0512345678', '+966512345678', '966 51 234 5678', '051-234-5678', '٠٥١٢٣٤٥٦٧٨']);

it('turns a location in Jubail into a Saudi address with a delivery quote', function () {
    Http::fake(['nominatim.openstreetmap.org/*' => Http::response([
        'address' => [
            'road' => 'Al Usul Street',
            'suburb' => 'Al Safat',
            'city' => 'Jubail',
            'postcode' => '35514',
            'country_code' => 'sa',
            'ISO3166-2-lvl4' => 'SA-04',
        ],
    ])]);

    getJson(route('harbouredge.location.reverse', ['lat' => 27.0046, 'lng' => 49.6460]))
        ->assertOk()
        ->assertJson([
            'country' => 'SA',
            'state' => 'Eastern Province',
            'city' => 'Jubail',
            'postcode' => '35514',
            'quote' => ['rate' => 20, 'days' => '1-2'],
        ]);
});

it('tells the customer when their location is outside Saudi Arabia', function () {
    Http::fake(['nominatim.openstreetmap.org/*' => Http::response([
        'address' => ['city' => 'Dubai', 'country_code' => 'ae'],
    ])]);

    getJson(route('harbouredge.location.reverse', ['lat' => 25.2, 'lng' => 55.27]))
        ->assertUnprocessable()
        ->assertJsonFragment(['message' => trans('shop::app.harbouredge.shipping.outside-saudi')]);
});

it('fails gracefully when the location service is down', function () {
    Http::fake(['nominatim.openstreetmap.org/*' => Http::response([], 500)]);

    getJson(route('harbouredge.location.reverse', ['lat' => 24.7, 'lng' => 46.7]))
        ->assertStatus(503);
});

it('returns delivery quotes for all 13 regions', function () {
    getJson(route('harbouredge.location.quotes'))
        ->assertOk()
        ->assertJsonCount(13, 'data')
        ->assertJsonPath('data.Eastern Province.rate', 20);
});
