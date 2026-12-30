<?php

namespace App\Suggestions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Webkul\Product\Repositories\ProductRepository;
use Webkul\Shop\Http\Resources\ProductResource;

/**
 * "Suggested for you" for the website and the app, and the views and searches that feed it.
 */
class SuggestionController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        protected Recommender $recommender,
        protected BrowsingRepository $browsingRepository,
        protected ProductRepository $productRepository,
    ) {}

    /**
     * Suggested products for the website's home page, as product cards.
     */
    public function web(Request $request): JsonResource
    {
        $suggestions = $this->recommender->suggest(
            auth()->guard('customer')->id(),
            $this->visitor($request),
            12,
        );

        $products = $this->productRepository->findWhereIn('id', $suggestions['ids'])
            ->sortBy(fn ($product) => array_search($product->id, $suggestions['ids'], true))
            ->filter(fn ($product) => $product->getTypeInstance()->isSaleable())
            ->values();

        return ProductResource::collection($products)->additional(['personal' => $suggestions['personal']]);
    }

    /**
     * Suggested products for the app, as ready-made cards in one reply.
     *
     * The list of ids stays empty, so older app builds that fetched each id on its own show no row
     * instead of sending a dozen product requests at once.
     */
    public function api(Request $request): JsonResponse
    {
        $suggestions = $this->recommender->suggest(
            Auth::guard('sanctum')->id(),
            $this->visitor($request),
            12,
        );

        return response()->json(['data' => [
            'ids' => [],
            'personal' => $suggestions['personal'],
            'products' => $this->cards($suggestions['ids']),
        ]]);
    }

    /**
     * Light product cards for the app, in the order given, leaving out products that cannot be bought.
     *
     * @param  array<int, int>  $ids
     * @return array<int, array<string, mixed>>
     */
    protected function cards(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return $this->productRepository->findWhereIn('id', $ids)
            ->sortBy(fn ($product) => array_search($product->id, $ids, true))
            ->filter(fn ($product) => $product->getTypeInstance()->isSaleable())
            ->map(function ($product) {
                $prices = $product->getTypeInstance()->getProductPrices();

                $image = product_image()->getProductBaseImage($product);

                $regular = (float) ($prices['regular']['price'] ?? 0);

                $final = (float) ($prices['final']['price'] ?? $regular);

                $onSale = $final > 0 && $final < $regular;

                return [
                    'id' => $product->id,
                    'sku' => $product->sku,
                    'type' => $product->type,
                    'name' => $product->name,
                    'price' => $onSale ? $regular : $final,
                    'formattedPrice' => $onSale ? $prices['regular']['formatted_price'] : $prices['final']['formatted_price'],
                    'specialPrice' => $onSale ? $final : null,
                    'formattedSpecialPrice' => $onSale ? $prices['final']['formatted_price'] : null,
                    'baseImageUrl' => $image['medium_image_url'] ?? null,
                    'isSaleable' => true,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Record a product view or a search from the website.
     */
    public function recordWeb(Request $request): JsonResponse
    {
        return $this->record($request, auth()->guard('customer')->id());
    }

    /**
     * Record a product view or a search from the app.
     */
    public function recordApi(Request $request): JsonResponse
    {
        return $this->record($request, Auth::guard('sanctum')->id());
    }

    /**
     * Validate and save one view or search.
     */
    protected function record(Request $request, ?int $customerId): JsonResponse
    {
        $data = $request->validate([
            'kind' => ['required', 'in:view,search'],
            'product_id' => ['required_if:kind,view', 'nullable', 'integer', 'min:1'],
            'term' => ['required_if:kind,search', 'nullable', 'string', 'min:2', 'max:100'],
        ]);

        $this->browsingRepository->record(
            $customerId,
            $this->visitor($request),
            $data['kind'],
            $data['kind'] === Browsing::VIEW ? (int) $data['product_id'] : null,
            $data['kind'] === Browsing::SEARCH ? mb_strtolower(trim($data['term'])) : null,
        );

        return response()->json(['data' => ['recorded' => true]]);
    }

    /**
     * The anonymous id the browser or the app keeps for this shopper.
     */
    protected function visitor(Request $request): ?string
    {
        $visitor = (string) ($request->header('X-Visitor-Id') ?: $request->input('visitor') ?: $request->cookie('he_visitor', ''));

        return preg_match('/^[A-Za-z0-9_-]{16,64}$/', $visitor) ? $visitor : null;
    }
}
