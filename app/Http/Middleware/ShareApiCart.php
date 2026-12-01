<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Webkul\BagistoApi\Services\CartTokenService;
use Webkul\Checkout\Facades\Cart;

/**
 * Makes the cart from the API's Bearer token the current cart for the request.
 *
 * Parts of Bagisto read the cart from the Cart facade rather than the token (for example cash on
 * delivery checks the cart's items to decide whether it is offered), so without this the app would
 * not see every payment method the website shows.
 */
class ShareApiCart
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
        if ($request->is('api/shop/*') && ($token = $request->bearerToken())) {
            $cart = $this->cartTokens->getCartByToken($token);

            if ($cart) {
                Cart::setCart($cart);
            }
        }

        return $next($request);
    }
}
