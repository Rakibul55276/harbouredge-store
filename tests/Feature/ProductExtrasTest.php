<?php

use App\Catalog\ProductExtras;
use Illuminate\Support\Carbon;
use Webkul\Product\Repositories\ProductReviewRepository;
use Webkul\Shop\Tests\ShopTestCase;

use function Pest\Laravel\getJson;

uses(ShopTestCase::class);

/**
 * Add a review to a product with the given status.
 */
function reviewProduct(int $productId, int $rating, string $status = 'approved'): void
{
    app(ProductReviewRepository::class)->create([
        'product_id' => $productId,
        'title' => 'Review',
        'comment' => 'Good',
        'rating' => $rating,
        'name' => 'Tester',
        'status' => $status,
    ]);
}

it('averages approved reviews only', function () {
    $product = engagementProduct();

    reviewProduct($product->id, 5);
    reviewProduct($product->id, 4);
    reviewProduct($product->id, 1, 'pending');

    $extras = app(ProductExtras::class)->forProducts([$product->id]);

    expect($extras[$product->id]['rating'])->toEqual(4.5)
        ->and($extras[$product->id]['reviews'])->toBe(2)
        ->and($extras[$product->id]['deal_ends_at'])->toBeNull();
});

it('gives the end of the last day of an active dated sale', function () {
    Carbon::setTestNow('2026-12-20 10:00:00');

    $extras = app(ProductExtras::class);

    $active = (object) ['special_price' => 9, 'special_price_from' => '2026-12-01', 'special_price_to' => '2026-12-31'];
    $future = (object) ['special_price' => 9, 'special_price_from' => '2026-12-25', 'special_price_to' => '2026-12-31'];
    $ended = (object) ['special_price' => 9, 'special_price_from' => null, 'special_price_to' => '2026-12-19'];
    $undated = (object) ['special_price' => 9, 'special_price_from' => null, 'special_price_to' => null];

    expect($extras->dealEndsAt($active))->toBe(Carbon::parse('2026-12-31')->endOfDay()->toIso8601String())
        ->and($extras->dealEndsAt($future))->toBeNull()
        ->and($extras->dealEndsAt($ended))->toBeNull()
        ->and($extras->dealEndsAt($undated))->toBeNull();

    Carbon::setTestNow();
});

it('answers the app only with the storefront key', function () {
    $product = engagementProduct();

    reviewProduct($product->id, 3);

    getJson('/api/harbouredge/products/extras?ids='.$product->id)->assertUnauthorized();

    getJson('/api/harbouredge/products/extras?ids='.$product->id.',abc', appHeaders())
        ->assertOk()
        ->assertJsonPath('data.'.$product->id.'.rating', 3)
        ->assertJsonPath('data.'.$product->id.'.reviews', 1);
});

it('returns an empty object for no ids', function () {
    getJson('/api/harbouredge/products/extras', appHeaders())
        ->assertOk()
        ->assertExactJson(['data' => []]);
});
