<?php

namespace App\Location;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Webkul\BagistoApi\Services\CartTokenService;
use Webkul\Checkout\Facades\Cart;

/**
 * Saves the delivery spot from the website checkout and from the app, and gives the map settings.
 */
class DeliveryLocationController
{
    /**
     * Create a new controller instance.
     */
    public function __construct(protected DeliveryLocations $deliveryLocations) {}

    /**
     * Save the spot for the website visitor's cart.
     */
    public function web(Request $request): JsonResponse
    {
        return $this->save($request, Cart::getCart()?->id);
    }

    /**
     * Save the spot for the app's cart, found from its Bearer token.
     */
    public function api(Request $request, CartTokenService $cartTokens): JsonResponse
    {
        $token = $request->bearerToken();

        return $this->save($request, $token ? $cartTokens->getCartByToken($token)?->id : null);
    }

    /**
     * Validate and store the spot against a cart. Only points inside Saudi Arabia are accepted.
     */
    protected function save(Request $request, ?int $cartId): JsonResponse
    {
        $data = $request->validate([
            'lat' => ['required', 'numeric', 'between:16,33'],
            'lng' => ['required', 'numeric', 'between:34,56'],
            'accuracy' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'confirmed' => ['nullable', 'boolean'],
        ]);

        if (! $cartId) {
            return response()->json(['message' => trans('shop::app.harbouredge.order-note.no-cart')], 404);
        }

        return response()->json(['data' => $this->deliveryLocations->rememberForCart(
            $cartId,
            (float) $data['lat'],
            (float) $data['lng'],
            isset($data['accuracy']) ? (int) round($data['accuracy']) : null,
            (bool) ($data['confirmed'] ?? false),
        )]);
    }
}
