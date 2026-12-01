<?php

namespace App\Catalog;

use Webkul\Category\Repositories\CategoryRepository;
use Webkul\Product\Contracts\Product;

/**
 * Puts a newly created product in the category chosen for its SKU on the create-product form.
 */
class AssignCreateCategory
{
    /**
     * Create a new listener instance.
     */
    public function __construct(protected CategoryRepository $categoryRepository) {}

    /**
     * Handle the catalog.product.create.after event.
     */
    public function handle(Product $product): void
    {
        $categoryId = (int) request()->input('he_sku_category_id');

        if (! $categoryId || ! $this->categoryRepository->find($categoryId)) {
            return;
        }

        $product->categories()->syncWithoutDetaching([$categoryId]);
    }
}
