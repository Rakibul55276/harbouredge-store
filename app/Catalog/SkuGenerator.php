<?php

namespace App\Catalog;

use Illuminate\Support\Str;
use Webkul\Category\Repositories\CategoryRepository;
use Webkul\Product\Repositories\ProductRepository;

/**
 * Category-based SKUs in the store's existing pattern: HE-<category code>-<3 digits>, e.g. HE-FT-019.
 */
class SkuGenerator
{
    /**
     * Brand part of every SKU.
     */
    public const BRAND = 'HE';

    /**
     * Category code per category URL key, as used by the existing catalogue.
     *
     * @var array<string, string>
     */
    public const CODES = [
        'foot-protection' => 'FT',
        'protective-clothing' => 'CL',
        'eye-protection' => 'EY',
        'head-protection' => 'HD',
        'hand-protection' => 'HN',
        'hearing-protection' => 'HR',
        'respiratory-protection' => 'RS',
        'fall-protection' => 'FL',
        'high-visibility' => 'HV',
        'welding-protection' => 'WD',
        'first-aid' => 'FA',
        'fire-safety' => 'FR',
        'site-safety' => 'ST',
        'gas-detection' => 'GS',
        'heat-weather' => 'HT',
    ];

    /**
     * Create a new generator instance.
     */
    public function __construct(
        protected ProductRepository $productRepository,
        protected CategoryRepository $categoryRepository,
    ) {}

    /**
     * The category code for a category URL key; new categories get their first two letters.
     */
    public function code(string $slug): string
    {
        return self::CODES[$slug] ?? Str::upper(Str::substr(Str::slug($slug, ''), 0, 2) ?: 'GN');
    }

    /**
     * The categories a new product can be placed in, with the code each one uses.
     *
     * @return array<int, array{id: int, name: string, code: string}>
     */
    public function categories(): array
    {
        return $this->categoryRepository->getVisibleCategoryTree(core()->getCurrentChannel()->root_category_id)
            ->map(fn ($category) => [
                'id' => $category->id,
                'name' => $category->name,
                'code' => $this->code((string) $category->slug),
            ])
            ->values()
            ->all();
    }

    /**
     * The next free SKU for a category, e.g. HE-FT-014 when HE-FT-013 is the highest.
     */
    public function next(int $categoryId): ?string
    {
        $category = $this->categoryRepository->find($categoryId);

        if (! $category) {
            return null;
        }

        $prefix = self::BRAND.'-'.$this->code((string) $category->slug).'-';

        $highest = $this->productRepository
            ->scopeQuery(fn ($query) => $query->where('sku', 'like', $prefix.'%'))
            ->pluck('sku')
            ->map(fn ($sku) => (int) Str::after($sku, $prefix))
            ->max() ?? 0;

        return $prefix.str_pad((string) ($highest + 1), 3, '0', STR_PAD_LEFT);
    }
}
