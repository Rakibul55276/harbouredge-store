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
     * Suggested product ids for the app.
     */
    public function api(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->recommender->suggest(
            Auth::guard('sanctum')->id(),
            $this->visitor($request),
            12,
        )]);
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
