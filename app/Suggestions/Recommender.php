<?php

namespace App\Suggestions;

/**
 * Picks "Suggested for you" products from what the shopper bought, opened and searched for.
 *
 * Each signal scores the categories of its products (a purchase counts most, then a search, then a
 * view). Products in the best-scoring categories are ranked by those scores, with a lift for ones the
 * shopper opened but did not buy. Bought products are left out, and shoppers with no history see
 * featured and new products.
 */
class Recommender
{
    /**
     * Weight of one order containing the product.
     */
    protected const PURCHASE = 5;

    /**
     * Weight of a product matching one of the shopper's searches.
     */
    protected const SEARCH = 3;

    /**
     * Weight of one view of the product, counted up to three views.
     */
    protected const VIEW = 2;

    /**
     * How many top categories to draw suggestions from.
     */
    protected const CATEGORIES = 4;

    /**
     * Create a new instance.
     */
    public function __construct(protected BrowsingRepository $browsingRepository) {}

    /**
     * Product ids to suggest, best first, and whether they come from the shopper's own history.
     *
     * @return array{ids: array<int, int>, personal: bool}
     */
    public function suggest(?int $customerId, ?string $visitorId, int $limit = 12): array
    {
        $channel = core()->getCurrentChannelCode();

        $locale = core()->getRequestedLocaleCode();

        $purchases = $this->browsingRepository->purchaseCounts($customerId);

        $views = $this->browsingRepository->viewCounts($customerId, $visitorId);

        $searched = [];

        foreach ($this->browsingRepository->recentTerms($customerId, $visitorId) as $term) {
            foreach ($this->browsingRepository->productsMatching($term, $channel, $locale) as $productId) {
                $searched[$productId] = ($searched[$productId] ?? 0) + 1;
            }
        }

        $signals = [];

        foreach ($purchases as $productId => $orders) {
            $signals[$productId] = ($signals[$productId] ?? 0) + $orders * self::PURCHASE;
        }

        foreach ($searched as $productId => $hits) {
            $signals[$productId] = ($signals[$productId] ?? 0) + $hits * self::SEARCH;
        }

        foreach ($views as $productId => $hits) {
            $signals[$productId] = ($signals[$productId] ?? 0) + min($hits, 3) * self::VIEW;
        }

        $scores = [];

        foreach ($this->browsingRepository->categoriesOf(array_keys($signals)) as $productId => $categoryIds) {
            foreach ($categoryIds as $categoryId) {
                $scores[$categoryId] = ($scores[$categoryId] ?? 0) + $signals[$productId];
            }
        }

        arsort($scores);

        $ranked = [];

        $candidates = $this->browsingRepository->productsInCategories(array_slice(array_keys($scores), 0, self::CATEGORIES), $channel, $locale);

        foreach ($candidates as $productId => $categoryIds) {
            if (isset($purchases[$productId])) {
                continue;
            }

            $score = 0;

            foreach ($categoryIds as $categoryId) {
                $score += $scores[$categoryId] ?? 0;
            }

            $ranked[$productId] = $score + min($views[$productId] ?? 0, 3) * 1.5 + ($searched[$productId] ?? 0) * 2;
        }

        arsort($ranked);

        $ids = array_slice(array_keys($ranked), 0, $limit);

        if (count($ids) < $limit) {
            foreach ($this->browsingRepository->popular($channel, $locale, $limit * 2) as $productId) {
                if (count($ids) >= $limit) {
                    break;
                }

                if (! in_array($productId, $ids, true) && ! isset($purchases[$productId])) {
                    $ids[] = $productId;
                }
            }
        }

        return ['ids' => $ids, 'personal' => $ranked !== []];
    }
}
