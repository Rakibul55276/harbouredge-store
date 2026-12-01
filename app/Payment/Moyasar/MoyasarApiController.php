<?php

namespace App\Payment\Moyasar;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;
use Webkul\BagistoApi\Services\CartTokenService;
use Webkul\Checkout\Contracts\Cart as CartContract;
use Webkul\Checkout\Facades\Cart;
use Webkul\Sales\Contracts\Order;

/**
 * Moyasar payments for the mobile app.
 *
 * The app takes the payment itself with Moyasar's Flutter SDK (mada, cards, STC Pay, Apple Pay)
 * using the settings from checkout(), then sends the payment id to confirm(). The server fetches
 * the payment from Moyasar and only creates the order when it is paid for exactly this cart.
 * The cart is identified by the same Bearer token the rest of the shop API uses.
 */
class MoyasarApiController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        protected MoyasarOrderService $orders,
        protected CartTokenService $cartTokens,
    ) {}

    /**
     * Payment settings for the Moyasar SDK, for the cart in the Bearer token.
     */
    public function checkout(Request $request): JsonResponse
    {
        $cart = $this->cart($request);

        if ($cart instanceof JsonResponse) {
            return $cart;
        }

        if ($cart->payment?->method !== 'moyasar') {
            return $this->error(trans('shop::app.harbouredge.moyasar.api.select-method'), 422);
        }

        $payment = app(MoyasarPayment::class);

        if (! $payment->isAvailable()) {
            return $this->error(trans('shop::app.harbouredge.moyasar.api.unavailable'), 422);
        }

        Cart::setCart($cart);

        Cart::collectTotals();

        $cart = Cart::getCart();

        return new JsonResponse(['data' => [
            'publishable_key' => $payment->getConfigData('publishable_key'),
            'amount' => $this->orders->toHalalas($cart->grand_total),
            'currency' => $cart->cart_currency_code,
            'description' => core()->getCurrentChannel()->name.' - cart #'.$cart->id,
            'metadata' => ['cart_id' => (string) $cart->id],
            'methods' => $payment->getEnabledMethods(),
            'callback_url' => route('moyasar.app-return'),
        ]]);
    }

    /**
     * Confirm a payment made in the app and create the order.
     */
    public function confirm(Request $request): JsonResponse
    {
        $paymentId = (string) $request->input('payment_id', '');

        if (! preg_match('/^[A-Za-z0-9_-]{1,64}$/', $paymentId)) {
            return $this->error(trans('shop::app.harbouredge.moyasar.api.payment-id'), 422);
        }

        if ($order = $this->orders->orderForPayment($paymentId)) {
            return $this->orderResponse($order, 200);
        }

        $cart = $this->cart($request);

        if ($cart instanceof JsonResponse) {
            return $cart;
        }

        if ($order = $this->orders->existingOrder($cart->id)) {
            return $this->orderResponse($order, 200);
        }

        if ($cart->payment?->method !== 'moyasar') {
            return $this->error(trans('shop::app.harbouredge.moyasar.api.select-method'), 422);
        }

        Cart::setCart($cart);

        Cart::collectTotals();

        $cart = Cart::getCart();

        $check = $this->orders->verify($paymentId, $cart);

        return match ($check['result']) {
            MoyasarOrderService::VERIFY_FAILED => $this->error(trans('shop::app.harbouredge.moyasar.verify-failed'), 502),
            MoyasarOrderService::DECLINED => $this->error($check['message'] ?? trans('shop::app.harbouredge.moyasar.declined'), 402),
            MoyasarOrderService::MISMATCH => $this->error(trans('shop::app.harbouredge.moyasar.mismatch'), 409),
            default => $this->orderResponse($this->orders->placeOrder($cart, $check['payment']), 201),
        };
    }

    /**
     * Landing page Moyasar returns to after 3-D Secure; the app closes its web view here.
     */
    public function appReturn(): View
    {
        return view('harbouredge.moyasar.app-return');
    }

    /**
     * The active cart for the request's Bearer token, or an error response.
     */
    protected function cart(Request $request): CartContract|JsonResponse
    {
        $token = $request->bearerToken();

        if (! $token) {
            return $this->error(trans('shop::app.harbouredge.moyasar.api.token-required'), 401);
        }

        $cart = $this->cartTokens->getCartByToken($token);

        if (! $cart || ! $cart->items()->count()) {
            return $this->error(trans('shop::app.harbouredge.moyasar.api.cart-not-found'), 404);
        }

        return $cart;
    }

    /**
     * The order summary returned to the app.
     */
    protected function orderResponse(Order $order, int $status): JsonResponse
    {
        return new JsonResponse(['data' => [
            'order_id' => $order->id,
            'increment_id' => $order->increment_id,
            'status' => $order->status,
            'grand_total' => (float) $order->grand_total,
            'currency' => $order->order_currency_code,
        ]], $status);
    }

    /**
     * A JSON error in the same shape the app gets from the rest of the API.
     */
    protected function error(string $message, int $status): JsonResponse
    {
        return new JsonResponse(['message' => $message], $status);
    }
}
