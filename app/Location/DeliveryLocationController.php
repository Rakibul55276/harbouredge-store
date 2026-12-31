<?php

namespace App\Location;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Webkul\BagistoApi\Services\CartTokenService;
use Webkul\Checkout\Facades\Cart;

/**
 * The delivery spot and National Address at checkout, for the website and the app: saving them with
 * the cart, looking up a short address, and the customer's saved locations.
 */
class DeliveryLocationController
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        protected DeliveryLocations $deliveryLocations,
        protected NationalAddress $nationalAddress,
        protected CustomerLocationRepository $customerLocationRepository,
    ) {}

    /**
     * Save for the website visitor's cart.
     */
    public function web(Request $request): JsonResponse
    {
        return $this->save($request, Cart::getCart()?->id);
    }

    /**
     * Save for the app's cart, found from its Bearer token.
     */
    public function api(Request $request, CartTokenService $cartTokens): JsonResponse
    {
        $token = $request->bearerToken();

        return $this->save($request, $token ? $cartTokens->getCartByToken($token)?->id : null);
    }

    /**
     * Full address for a short address, from Saudi Post when the lookup is set up.
     */
    public function national(Request $request): JsonResponse
    {
        $data = $request->validate(['short' => ['required', 'string', 'max:20']]);

        $short = NationalAddress::clean(['short_address' => $data['short']])['short_address'];

        if (! $short) {
            return response()->json(['message' => trans('shop::app.harbouredge.location.bad-short')], 422);
        }

        if (! $this->nationalAddress->canLookUp()) {
            return response()->json(['data' => ['short_address' => $short], 'lookup' => false]);
        }

        $found = $this->nationalAddress->lookUp($short, app()->getLocale() === 'ar' ? 'ar' : 'en');

        if (! $found) {
            return response()->json(['message' => trans('shop::app.harbouredge.location.short-not-found')], 404);
        }

        return response()->json(['data' => $found, 'lookup' => true]);
    }

    /**
     * The signed-in website customer's saved locations.
     */
    public function savedWeb(): JsonResponse
    {
        return $this->saved(auth()->guard('customer')->id());
    }

    /**
     * The signed-in app customer's saved locations.
     */
    public function savedApi(): JsonResponse
    {
        return $this->saved(Auth::guard('sanctum')->id());
    }

    /**
     * Saved locations, newest first.
     */
    protected function saved(?int $customerId): JsonResponse
    {
        $locations = $customerId
            ? $this->customerLocationRepository->forCustomer($customerId)->map(fn ($location) => $this->customerLocationRepository->present($location))->values()
            : collect();

        return response()->json(['data' => $locations]);
    }

    /**
     * Validate and store the spot and/or National Address against a cart, first clearing what it held when
     * asked to replace it. Spots must be in Saudi Arabia.
     */
    protected function save(Request $request, ?int $cartId): JsonResponse
    {
        $data = $request->validate([
            'lat' => ['nullable', 'required_with:lng', 'numeric', 'between:16,33'],
            'lng' => ['nullable', 'required_with:lat', 'numeric', 'between:34,56'],
            'accuracy' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'confirmed' => ['nullable', 'boolean'],
            'short_address' => ['nullable', 'string', 'max:20'],
            'building_number' => ['nullable', 'string', 'max:10'],
            'additional_number' => ['nullable', 'string', 'max:10'],
            'replace' => ['nullable', 'boolean'],
        ]);

        if (! $cartId) {
            return response()->json(['message' => trans('shop::app.harbouredge.order-note.no-cart')], 404);
        }

        if (! empty($data['replace'])) {
            $this->deliveryLocations->forgetForCart($cartId);
        }

        $saved = [];

        if (isset($data['lat'], $data['lng'])) {
            $saved = $this->deliveryLocations->rememberForCart(
                $cartId,
                (float) $data['lat'],
                (float) $data['lng'],
                isset($data['accuracy']) ? (int) round($data['accuracy']) : null,
                (bool) ($data['confirmed'] ?? false),
            );
        }

        if ($request->hasAny(['short_address', 'building_number', 'additional_number'])) {
            $saved = $this->deliveryLocations->rememberNationalForCart($cartId, $data);
        }

        return response()->json(['data' => $saved ?: $this->deliveryLocations->forCart($cartId)]);
    }
}
