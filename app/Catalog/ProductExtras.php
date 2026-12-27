<?php

namespace App\Catalog;

use Illuminate\Support\Carbon;
use Webkul\Product\Repositories\ProductRepository;
use Webkul\Product\Repositories\ProductReviewRepository;

/**
 * Card extras the app shows on product lists: star rating, review count and when a sale price ends.
 */
class ProductExtras
{
    /**
     * The most products answered in one request.
     */
    public const MAX_IDS = 60;

    /**
     * Create a new instance.
     */
    public function __construct(
        protected ProductRepository $productRepository,
        protected ProductReviewRepository $productReviewRepository,
    ) {}

    /**
     * Extras keyed by product id, for the given ids.
     *
     * @param  array<int>  $ids
     * @return array<int, array{rating: float, reviews: int, deal_ends_at: ?string}>
     */
    public function forProducts(array $ids): array
    {
        $ids = array_slice(array_values(array_unique(array_filter(array_map('intval', $ids)))), 0, self::MAX_IDS);

        if (! $ids) {
            return [];
        }

        $ratings = $this->productReviewRepository
            ->scopeQuery(fn ($query) => $query
                ->selectRaw('product_id, AVG(rating) AS average, COUNT(*) AS total')
                ->where('status', 'approved')
                ->whereIn('product_id', $ids)
                ->groupBy('product_id'))
            ->all()
            ->keyBy('product_id');

        $extras = [];

        foreach ($this->productRepository->findWhereIn('id', $ids) as $product) {
            $rating = $ratings->get($product->id);

            $extras[$product->id] = [
                'rating' => $rating ? round((float) $rating->average, 1) : 0.0,
                'reviews' => $rating ? (int) $rating->total : 0,
                'deal_ends_at' => $this->dealEndsAt($product),
            ];
        }

        return $extras;
    }

    /**
     * End of the last day of an active, dated special price, or null when there is none.
     */
    public function dealEndsAt(object $product): ?string
    {
        if ($product->special_price === null || $product->special_price === '' || empty($product->special_price_to)) {
            return null;
        }

        $today = Carbon::now()->startOfDay();

        if (! empty($product->special_price_from) && Carbon::parse($product->special_price_from)->startOfDay()->gt($today)) {
            return null;
        }

        $ends = Carbon::parse($product->special_price_to)->endOfDay();

        return $ends->lt(Carbon::now()) ? null : $ends->toIso8601String();
    }
}
