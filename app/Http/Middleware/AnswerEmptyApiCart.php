<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Webkul\BagistoApi\Services\CartTokenService;

/**
 * Answers the app's "get cart" call for a cart that has no items left.
 *
 * Bagisto's API recalculates the cart before returning it, and recalculating an empty cart clears it,
 * so the API then fails with a server error. That happens right after a customer removes the last item,
 * which made the app report that the item could not be removed.
 */
class AnswerEmptyApiCart
{
    /**
     * Create a new middleware instance.
     */
    public function __construct(protected CartTokenService $cartTokens) {}

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('post') || ! $request->is('api/shop/cart') || ! ($token = $request->bearerToken())) {
            return $next($request);
        }

        $cart = $this->cartTokens->getCartByToken($token);

        if (! $cart || $cart->items()->exists()) {
            return $next($request);
        }

        $zero = core()->formatPrice(0);

        return response()->json([
            'id' => $cart->id,
            'customerId' => $cart->customer_id,
            'channelId' => $cart->channel_id,
            'itemsCount' => 0,
            'itemsQty' => 0,
            'items' => [],
            'couponCode' => null,
            'subtotal' => 0,
            'grandTotal' => 0,
            'taxAmount' => 0,
            'discountAmount' => 0,
            'shippingAmount' => 0,
            'formattedSubtotal' => $zero,
            'formattedGrandTotal' => $zero,
            'formattedTaxTotal' => $zero,
            'formattedDiscountAmount' => $zero,
            'formattedShippingAmount' => $zero,
        ]);
    }
}
