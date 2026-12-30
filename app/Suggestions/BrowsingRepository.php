<?php

namespace App\Suggestions;

use Illuminate\Support\Facades\DB;
use Webkul\Core\Eloquent\Repository;

/**
 * Shoppers' views, searches and purchases, read back as weights for suggestions.
 */
class BrowsingRepository extends Repository
{
    /**
     * Specify the model class name.
     */
    public function model(): string
    {
        return Browsing::class;
    }

    /**
     * Record a view or a search, skipping an exact repeat within the last ten minutes.
     */
    public function record(?int $customerId, ?string $visitorId, string $kind, ?int $productId, ?string $term): void
    {
        if (! $customerId && ! $visitorId) {
            return;
        }

        $repeat = $this->shopper($this->getModel()->newQuery(), $customerId, $visitorId)
            ->where('kind', $kind)
            ->where('product_id', $productId)
            ->where('term', $term)
            ->where('created_at', '>=', now()->subMinutes(10))
            ->exists();

        if (! $repeat) {
            $this->create([
                'customer_id' => $customerId,
                'visitor_id' => $visitorId,
                'kind' => $kind,
                'product_id' => $productId,
                'term' => $term,
            ]);
        }
    }

    /**
     * How often each product was viewed in the last 90 days, by product id.
     *
     * @return array<int, int>
     */
    public function viewCounts(?int $customerId, ?string $visitorId): array
    {
        return $this->shopper($this->getModel()->newQuery(), $customerId, $visitorId)
            ->where('kind', Browsing::VIEW)
            ->where('created_at', '>=', now()->subDays(90))
            ->whereNotNull('product_id')
            ->groupBy('product_id')
            ->selectRaw('product_id, COUNT(*) as hits')
            ->pluck('hits', 'product_id')
            ->map(fn ($hits) => (int) $hits)
            ->all();
    }

    /**
     * The shopper's latest search terms.
     *
     * @return array<int, string>
     */
    public function recentTerms(?int $customerId, ?string $visitorId, int $limit = 8): array
    {
        return $this->shopper($this->getModel()->newQuery(), $customerId, $visitorId)
            ->where('kind', Browsing::SEARCH)
            ->where('created_at', '>=', now()->subDays(60))
            ->whereNotNull('term')
            ->orderByDesc('id')
            ->limit(40)
            ->pluck('term')
            ->unique()
            ->take($limit)
            ->values()
            ->all();
    }

    /**
     * Products the customer bought in the last year, with how many orders each was in.
     *
     * @return array<int, int>
     */
    public function purchaseCounts(?int $customerId): array
    {
        if (! $customerId) {
            return [];
        }

        return DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.customer_id', $customerId)
            ->whereNull('order_items.parent_id')
            ->where('orders.status', '!=', 'canceled')
            ->where('orders.created_at', '>=', now()->subYear())
            ->groupBy('order_items.product_id')
            ->selectRaw('order_items.product_id, COUNT(DISTINCT orders.id) as hits')
            ->pluck('hits', 'order_items.product_id')
            ->map(fn ($hits) => (int) $hits)
            ->all();
    }

    /**
     * Visible products whose name matches the search term.
     *
     * @return array<int, int>
     */
    public function productsMatching(string $term, string $channel, string $locale, int $limit = 10): array
    {
        return $this->visibleProducts($channel, $locale)
            ->where('product_flat.name', 'like', '%'.addcslashes($term, '%_\\').'%')
            ->limit($limit)
            ->pluck('product_flat.product_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * Category ids of the given products, by product id.
     *
     * @return array<int, array<int, int>>
     */
    public function categoriesOf(array $productIds): array
    {
        if (! $productIds) {
            return [];
        }

        return DB::table('product_categories')
            ->whereIn('product_id', $productIds)
            ->get(['product_id', 'category_id'])
            ->groupBy('product_id')
            ->map(fn ($rows) => $rows->pluck('category_id')->map(fn ($id) => (int) $id)->all())
            ->all();
    }

    /**
     * Visible products in the given categories, newest first, with their categories.
     *
     * @return array<int, array<int, int>>
     */
    public function productsInCategories(array $categoryIds, string $channel, string $locale, int $limit = 60): array
    {
        if (! $categoryIds) {
            return [];
        }

        $ids = $this->visibleProducts($channel, $locale)
            ->join('product_categories', 'product_categories.product_id', '=', 'product_flat.product_id')
            ->whereIn('product_categories.category_id', $categoryIds)
            ->orderByDesc('product_flat.product_id')
            ->distinct()
            ->limit($limit)
            ->pluck('product_flat.product_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        return array_intersect_key($this->categoriesOf($ids), array_flip($ids)) + array_fill_keys($ids, []);
    }

    /**
     * Featured, then newest, visible products for shoppers with no history yet.
     *
     * @return array<int, int>
     */
    public function popular(string $channel, string $locale, int $limit): array
    {
        return $this->visibleProducts($channel, $locale)
            ->orderByDesc('product_flat.featured')
            ->orderByDesc('product_flat.new')
            ->orderByDesc('product_flat.product_id')
            ->limit($limit)
            ->pluck('product_flat.product_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * Which of the given products are still on sale in the store.
     *
     * @return array<int, int>
     */
    public function stillVisible(array $productIds, string $channel, string $locale): array
    {
        if (! $productIds) {
            return [];
        }

        return $this->visibleProducts($channel, $locale)
            ->whereIn('product_flat.product_id', $productIds)
            ->pluck('product_flat.product_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * Join the shopper's two identities: the signed-in customer and the device or browser.
     */
    protected function shopper($query, ?int $customerId, ?string $visitorId)
    {
        return $query->where(function ($query) use ($customerId, $visitorId) {
            if ($customerId) {
                $query->orWhere('customer_id', $customerId);
            }

            if ($visitorId) {
                $query->orWhere('visitor_id', $visitorId);
            }
        });
    }

    /**
     * Enabled products that are listed on their own (not size or colour variants).
     */
    protected function visibleProducts(string $channel, string $locale)
    {
        return DB::table('product_flat')
            ->where('product_flat.channel', $channel)
            ->where('product_flat.locale', $locale)
            ->where('product_flat.status', 1)
            ->where('product_flat.visible_individually', 1)
            ->whereNull('product_flat.parent_id');
    }
}
