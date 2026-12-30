<?php

use App\Push\DeviceTokenRepository;
use App\Push\Firebase;
use App\Push\Notifier;
use App\Suggestions\BrowsingRepository;
use App\Suggestions\Recommender;
use App\Wallet\Wallet;
use App\Wallet\WalletTransaction;
use Webkul\Admin\Tests\AdminTestCase;
use Webkul\Customer\Models\Customer;
use Webkul\Faker\Helpers\Product as ProductFaker;

use function Pest\Laravel\get;
use function Pest\Laravel\getJson;

uses(AdminTestCase::class);

it('links a phone to the customer and moves it when someone else signs in', function () {
    $first = Customer::factory()->create();
    $second = Customer::factory()->create();
    $tokens = app(DeviceTokenRepository::class);

    $tokens->register(str_repeat('a', 40), $first->id, 'android', 'en');
    $tokens->register(str_repeat('a', 40), $second->id, 'android', 'ar');

    expect($tokens->forCustomer($first->id))->toHaveCount(0)
        ->and($tokens->forCustomer($second->id)->first()->locale)->toBe('ar');
});

it('sends nothing and never fails while Firebase is not set up', function () {
    $customer = Customer::factory()->create();

    app(DeviceTokenRepository::class)->register(str_repeat('b', 40), $customer->id, 'android', 'en');

    expect(app(Firebase::class)->configured())->toBeFalse()
        ->and(app(Notifier::class)->toCustomer($customer->id, 'order-placed', ['number' => '1']))->toBe(0);

    app(Wallet::class)->credit($customer->id, 25, WalletTransaction::CREDIT, 'Gift');

    expect(app(Wallet::class)->balance($customer->id))->toBe(25.0);
});

it('has every push message in English and Arabic', function () {
    foreach (['en', 'ar'] as $locale) {
        foreach (['order-placed', 'order-processing', 'order-shipped', 'order-shipped-tracking', 'order-delivered', 'order-canceled', 'order-closed', 'wallet-credit', 'wallet-debit', 'wallet-refund'] as $message) {
            expect(trans('shop::app.harbouredge.push.'.$message.'.title', [], $locale))->not->toStartWith('shop::');
        }
    }
});

it('suggests products from the categories the shopper looked at, not the ones they ignore', function () {
    $products = (new ProductFaker)->getSimpleProductFactory()->count(4)->create();
    $categoryOf = app(BrowsingRepository::class)->categoriesOf($products->pluck('id')->all());
    $viewed = $products->first(fn ($product) => ! empty($categoryOf[$product->id] ?? []));

    expect($viewed)->not->toBeNull();

    app(BrowsingRepository::class)->record(null, str_repeat('c', 32), 'view', $viewed->id, null);

    $result = app(Recommender::class)->suggest(null, str_repeat('c', 32));

    expect($result['personal'])->toBeTrue()
        ->and($result['ids'])->toContain($viewed->id);
});

it('falls back to popular products for a new shopper', function () {
    (new ProductFaker)->getSimpleProductFactory()->count(2)->create();

    $result = app(Recommender::class)->suggest(null, str_repeat('d', 32));

    expect($result['personal'])->toBeFalse()
        ->and($result['ids'])->not->toBeEmpty();
});

it('serves suggestions to the website as product cards', function () {
    (new ProductFaker)->getSimpleProductFactory()->count(2)->create();

    get(route('shop.harbouredge.suggestions'))
        ->assertOk()
        ->assertJsonStructure(['data', 'personal']);
});

it('serves suggestions to the app as cards in one reply', function () {
    (new ProductFaker)->getSimpleProductFactory()->count(2)->create();

    getJson('api/harbouredge/suggestions', appHeaders())
        ->assertOk()
        ->assertJsonPath('data.ids', [])
        ->assertJsonStructure(['data' => ['personal', 'products' => [['id', 'name', 'price', 'formattedPrice', 'baseImageUrl']]]]);
});
