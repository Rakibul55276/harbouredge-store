<?php

use App\Location\AddressBook;
use App\Location\DeliveryLocations;
use Webkul\Customer\Models\Customer;
use Webkul\Customer\Models\CustomerAddress;
use Webkul\Shop\Tests\ShopTestCase;

use function Pest\Laravel\deleteJson;
use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;
use function Pest\Laravel\putJson;

uses(ShopTestCase::class);

/**
 * A complete Saudi address as the app sends it.
 *
 * @return array<string, mixed>
 */
function bookAddress(array $overrides = []): array
{
    return array_merge([
        'label' => 'home',
        'first_name' => 'Rakib',
        'last_name' => 'Hasan',
        'email' => 'rakib@example.com',
        'street' => 'King Faisal Road, Al Dana',
        'state' => 'Eastern Province',
        'city' => 'Jubail',
        'postcode' => '35514',
        'phone' => '0572630756',
        'lat' => 27.0046,
        'lng' => 49.646,
        'accuracy' => 8,
        'confirmed' => true,
        'short_address' => 'rrrd2929',
        'building_number' => '2929',
        'additional_number' => '7788',
    ], $overrides);
}

/**
 * App headers for a signed-in customer.
 *
 * @return array<string, string>
 */
function bookHeaders(Customer $customer): array
{
    return appHeaders($customer->createToken('app')->plainTextToken);
}

it('saves an address with its label, spot and National Address, and makes the first one the default', function () {
    $customer = Customer::factory()->create();

    postJson('api/harbouredge/addresses', bookAddress(), bookHeaders($customer))
        ->assertCreated()
        ->assertJsonPath('data.label', 'home')
        ->assertJsonPath('data.default', true)
        ->assertJsonPath('data.short_address', 'RRRD2929')
        ->assertJsonPath('data.confirmed', true)
        ->assertJsonPath('data.phone', '0572630756');

    getJson('api/harbouredge/addresses', bookHeaders($customer))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.city', 'Jubail');
});

it('lists the default address first and moves the default when it is deleted', function () {
    $customer = Customer::factory()->create();

    $home = postJson('api/harbouredge/addresses', bookAddress(), bookHeaders($customer))->json('data.id');

    $office = postJson('api/harbouredge/addresses', bookAddress(['label' => 'office', 'default' => true]), bookHeaders($customer))->json('data.id');

    getJson('api/harbouredge/addresses', bookHeaders($customer))
        ->assertJsonPath('data.0.id', $office)
        ->assertJsonPath('data.1.default', false);

    deleteJson('api/harbouredge/addresses/'.$office, [], bookHeaders($customer))->assertOk();

    getJson('api/harbouredge/addresses', bookHeaders($customer))
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $home)
        ->assertJsonPath('data.0.default', true);
});

it('updates an address and keeps a custom name for other places', function () {
    $customer = Customer::factory()->create();

    $id = postJson('api/harbouredge/addresses', bookAddress(), bookHeaders($customer))->json('data.id');

    putJson('api/harbouredge/addresses/'.$id, bookAddress(['label' => 'other', 'label_name' => 'Site 2', 'city' => 'Dammam']), bookHeaders($customer))
        ->assertOk()
        ->assertJsonPath('data.label', 'other')
        ->assertJsonPath('data.label_name', 'Site 2')
        ->assertJsonPath('data.city', 'Dammam');
});

it('rejects addresses outside the Saudi rules', function () {
    $customer = Customer::factory()->create();

    postJson('api/harbouredge/addresses', bookAddress(['state' => 'XX', 'postcode' => '123', 'phone' => '12345']), bookHeaders($customer))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['state', 'postcode', 'phone']);
});

it('keeps each customer to their own addresses', function () {
    $owner = Customer::factory()->create();

    $id = postJson('api/harbouredge/addresses', bookAddress(), bookHeaders($owner))->json('data.id');

    $other = Customer::factory()->create();

    putJson('api/harbouredge/addresses/'.$id, bookAddress(), bookHeaders($other))->assertNotFound();

    deleteJson('api/harbouredge/addresses/'.$id, [], bookHeaders($other))->assertNotFound();

    expect(CustomerAddress::find($id))->not->toBeNull();
});

it('asks guests to sign in', function () {
    getJson('api/harbouredge/addresses', appHeaders())->assertUnauthorized();
});

it('labels an address saved at the website checkout with the cart spot', function () {
    $customer = Customer::factory()->create();

    $address = CustomerAddress::factory()->create(['customer_id' => $customer->id]);

    app(AddressBook::class)->tag($address, 'office', null, [
        'lat' => 24.7136,
        'lng' => 46.6753,
        'accuracy' => 12,
        'confirmed' => true,
        'national' => ['short_address' => 'RRRD2929'],
    ]);

    $details = app(AddressBook::class)->details($address->refresh());

    expect($details['label'])->toBe('office')
        ->and($details['lat'])->toBe(24.7136)
        ->and($details['short_address'])->toBe('RRRD2929');
});

it('forgets the cart spot when the customer switches address', function () {
    $locations = app(DeliveryLocations::class);

    $locations->rememberForCart(991, 24.7, 46.6, 10, true);

    $locations->forgetForCart(991);

    expect($locations->forCart(991))->toBe([]);
});
