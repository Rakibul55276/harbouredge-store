<?php

use App\Location\DeliveryLocations;
use App\Location\NationalAddress;
use App\Shipping\Saudi\SaudiRegions;
use Webkul\Admin\Tests\AdminTestCase;
use Webkul\Sales\Models\Order;

uses(AdminTestCase::class);

it('matches the region names map services use', function () {
    expect(SaudiRegions::fromName('Riyadh Province'))->toBe('Riyadh')
        ->and(SaudiRegions::fromName('Al Madinah Province'))->toBe('Madinah')
        ->and(SaudiRegions::fromName('المنطقة الشرقية'))->toBe('Eastern Province')
        ->and(SaudiRegions::fromName('Somewhere else'))->toBeNull();
});

it('saves the confirmed pin on the order with a Google Maps link', function () {
    $order = Order::factory()->create(['cart_id' => 987654]);

    $locations = app(DeliveryLocations::class);

    $locations->rememberForCart(987654, 27.0112345, 49.6587654, null, true);

    $locations->attachToOrder($order);

    $saved = $locations->forOrder($order->refresh());

    expect($saved['lat'])->toBe(27.0112345)
        ->and($saved['maps_url'])->toContain('27.0112345,49.6587654')
        ->and($saved['detail'])->toContain('confirmed');
});

it('refuses a pin outside Saudi Arabia', function () {
    $this->postJson(route('harbouredge.checkout.location'), ['lat' => 51.5, 'lng' => -0.12])
        ->assertStatus(422);
});

it('keeps only well-formed National Address parts', function () {
    expect(NationalAddress::clean(['short_address' => 'rrrd 2929', 'building_number' => '٢٩٢٩', 'additional_number' => '12']))
        ->toBe(['short_address' => 'RRRD2929', 'building_number' => '2929', 'additional_number' => null]);
});
