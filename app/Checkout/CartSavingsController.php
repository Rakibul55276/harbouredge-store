<?php

namespace App\Checkout;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Webkul\BagistoApi\Services\CartTokenService;
use Webkul\Checkout\Facades\Cart;

/**
 * Tells the website cart and the app what the customer saves on sale-priced items.
 */
class CartSavingsController
{
    /**
     * Create a new controller instance.
     */
    public function __construct(protected CartSavings $savings) {}

    /**
     * Savings for the website visitor's cart.
     */
    public function web(): JsonResponse
    {
        return response()->json(['data' => $this->savings->forCart(Cart::getCart())]);
    }

    /**
     * Savings for the app's cart, found from its Bearer token.
     */
    public function api(Request $request, CartTokenService $cartTokens): JsonResponse
    {
        $token = $request->bearerToken();

        $cart = $token ? $cartTokens->getCartByToken($token) : null;

        return response()->json(['data' => $this->savings->forCart($cart)]);
    }
}
