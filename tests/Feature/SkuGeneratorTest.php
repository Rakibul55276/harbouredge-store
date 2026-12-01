<?php

use App\Catalog\SkuGenerator;
use Webkul\Admin\Tests\AdminTestCase;
use Webkul\Category\Models\Category;
use Webkul\Product\Models\Product;

use function Pest\Laravel\get;
use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;

uses(AdminTestCase::class);

/**
 * A category with a given URL key, created for the test.
 */
function categoryWithSlug(string $slug): Category
{
    $category = Category::factory()->create();

    $category->translateOrNew(app()->getLocale())->slug = $slug;

    $category->save();

    return $category->refresh();
}

it('uses the HarbourEdge pattern and category codes', function () {
    $generator = app(SkuGenerator::class);

    expect($generator->code('foot-protection'))->toBe('FT')
        ->and($generator->code('hand-protection'))->toBe('HN')
        ->and($generator->code('tools'))->toBe('TO');
});

it('gives the next free number for a category', function () {
    $category = categoryWithSlug('foot-protection');

    Product::where('sku', 'like', 'HE-FT-%')->delete();

    Product::factory()->create(['sku' => 'HE-FT-007']);
    Product::factory()->create(['sku' => 'HE-FT-012']);
    Product::factory()->create(['sku' => 'HE-HD-099']);

    expect(app(SkuGenerator::class)->next($category->id))->toBe('HE-FT-013');
});

it('starts at 001 for a category without products', function () {
    $category = categoryWithSlug('ladders-'.uniqid());

    Product::where('sku', 'like', 'HE-LA-%')->delete();

    expect(app(SkuGenerator::class)->next($category->id))->toBe('HE-LA-001');
});

it('answers the admin generate request', function () {
    $category = categoryWithSlug('heat-weather');

    Product::where('sku', 'like', 'HE-HT-%')->delete();

    $this->loginAsAdmin();

    getJson(route('admin.harbouredge.sku.next', ['category_id' => $category->id]))
        ->assertOk()
        ->assertJsonPath('sku', 'HE-HT-001');

    getJson(route('admin.harbouredge.sku.next', ['category_id' => 999999]))->assertNotFound();
});

it('is only for signed-in admins', function () {
    getJson(route('admin.harbouredge.sku.next', ['category_id' => 1]))->assertRedirect();
});

it('shows the category picker on the products page', function () {
    $this->loginAsAdmin();

    get(route('admin.catalog.products.index'))
        ->assertOk()
        ->assertSee('he_sku_category_id', false);
});

it('puts a new product in the category chosen for its SKU', function () {
    $category = categoryWithSlug('site-safety');

    $this->loginAsAdmin();

    postJson(route('admin.catalog.products.store'), [
        'type' => 'simple',
        'attribute_family_id' => 1,
        'sku' => 'HE-ST-'.random_int(100, 999),
        'he_sku_category_id' => $category->id,
    ])->assertOk();

    expect(Product::latest('id')->first()->categories->pluck('id'))->toContain($category->id);
});
