<?php

use App\Storefront\HomeBanners;
use Webkul\Shop\Tests\ShopTestCase;
use Webkul\Theme\Models\Section;

use function Pest\Laravel\getJson;

uses(ShopTestCase::class);

/**
 * A live image carousel with English and Arabic slides, placed before every other section.
 */
function bannerCarousel(): Section
{
    $section = Section::factory()->create([
        'type' => 'image_carousel',
        'status' => 1,
        'sort_order' => -100,
    ]);

    $section->translateOrNew('en')->options = ['images' => [
        ['image' => 'storage/themes/default/sections/1/hero-en.webp', 'title' => 'Safety boots', 'link' => '/foot'],
        ['image' => '', 'title' => 'Empty slide'],
    ]];
    $section->translateOrNew('ar')->options = ['images' => [
        ['image' => 'storage/themes/default/sections/1/hero-ar.webp', 'title' => 'أحذية السلامة', 'link' => '/foot'],
    ]];
    $section->save();

    return $section;
}

it('gives the slides of the live image carousel in the asked locale', function () {
    bannerCarousel();

    $en = app(HomeBanners::class)->forLocale('en');
    $ar = app(HomeBanners::class)->forLocale('ar');

    expect($en)->toHaveCount(1)
        ->and($en[0]['title'])->toBe('Safety boots')
        ->and($en[0]['image'])->toEndWith('/storage/themes/default/sections/1/hero-en.webp')
        ->and($ar[0]['image'])->toEndWith('hero-ar.webp');
});

it('answers the app only with the storefront key and reads X-Locale', function () {
    bannerCarousel();

    getJson('/api/harbouredge/home-banners')->assertUnauthorized();

    getJson('/api/harbouredge/home-banners', appHeaders() + ['X-Locale' => 'ar'])
        ->assertOk()
        ->assertJsonPath('data.0.title', 'أحذية السلامة');
});
