<?php

namespace App\Checkout;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Webkul\BagistoApi\Services\CartTokenService;
use Webkul\Checkout\Facades\Cart;

/**
 * Saves the optional order note from the website checkout and from the app.
 */
class OrderNotesController
{
    /**
     * Create a new controller instance.
     */
    public function __construct(protected OrderNotes $orderNotes) {}

    /**
     * Save the note for the website visitor's cart.
     */
    public function web(Request $request): JsonResponse
    {
        return $this->save($request, Cart::getCart()?->id);
    }

    /**
     * Save the note for the app's cart, found from its Bearer token.
     */
    public function api(Request $request, CartTokenService $cartTokens): JsonResponse
    {
        $token = $request->bearerToken();

        return $this->save($request, $token ? $cartTokens->getCartByToken($token)?->id : null);
    }

    /**
     * Validate and store the note against a cart.
     */
    protected function save(Request $request, ?int $cartId): JsonResponse
    {
        $data = $request->validate(['note' => ['nullable', 'string', 'max:'.OrderNotes::MAX_LENGTH]]);

        if (! $cartId) {
            return response()->json(['message' => trans('shop::app.harbouredge.order-note.no-cart')], 404);
        }

        $this->orderNotes->rememberForCart($cartId, $data['note'] ?? null);

        return response()->json(['data' => ['note' => $this->orderNotes->forCart($cartId)]]);
    }
}
