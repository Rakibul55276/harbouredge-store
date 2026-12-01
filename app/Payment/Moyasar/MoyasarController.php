<?php

namespace App\Payment\Moyasar;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;
use Webkul\Checkout\Contracts\Cart as CartContract;
use Webkul\Checkout\Facades\Cart;
use Webkul\Sales\Contracts\Order;

/**
 * Shows the Moyasar payment form and turns a verified payment into an order.
 */
class MoyasarController extends Controller
{
    /**
     * Session key holding the cart id being paid for.
     */
    public const INTENT_KEY = 'moyasar_intent';

    /**
     * Create a new controller instance.
     */
    public function __construct(protected MoyasarOrderService $orders) {}

    /**
     * Show the payment form for the current cart.
     */
    public function pay(): View|RedirectResponse
    {
        $cart = Cart::getCart();

        if (! $cart || $cart->payment?->method !== 'moyasar') {
            return redirect()->route('shop.checkout.cart.index');
        }

        if (Cart::requiresSignInToCheckout()) {
            return redirect()->route('shop.checkout.onepage.index');
        }

        session()->put(self::INTENT_KEY, $cart->id);

        $payment = app(MoyasarPayment::class);

        return view('harbouredge.moyasar.pay', [
            'cart' => $cart,
            'amount' => $this->orders->toHalalas($cart->grand_total),
            'currency' => $cart->cart_currency_code,
            'publishableKey' => $payment->getConfigData('publishable_key'),
            'methods' => $payment->getEnabledMethods(),
            'storeName' => core()->getCurrentChannel()->name,
        ]);
    }

    /**
     * Moyasar redirects here with ?id=<payment id>. The payment is fetched from Moyasar and
     * checked (status, amount, currency, cart) before the order is created.
     */
    public function callback(Request $request): RedirectResponse
    {
        $cartId = session(self::INTENT_KEY);

        $paymentId = (string) $request->query('id');

        if (! $cartId || $paymentId === '') {
            return $this->failed(trans('shop::app.harbouredge.moyasar.not-started'));
        }

        if ($order = $this->orders->existingOrder($cartId)) {
            return $this->orderPlaced($order);
        }

        $cart = Cart::getCart();

        if (! $cart || $cart->id !== $cartId) {
            return $this->failed(trans('shop::app.harbouredge.moyasar.not-started'));
        }

        $check = $this->orders->verify($paymentId, $cart);

        return match ($check['result']) {
            MoyasarOrderService::VERIFY_FAILED => $this->retry(trans('shop::app.harbouredge.moyasar.verify-failed')),
            MoyasarOrderService::DECLINED => $this->retry($check['message'] ?? trans('shop::app.harbouredge.moyasar.declined')),
            MoyasarOrderService::MISMATCH => $this->failed(trans('shop::app.harbouredge.moyasar.mismatch')),
            default => $this->paid($cart, $check['payment']),
        };
    }

    /**
     * Place the order for a verified payment and send the customer to the success page.
     *
     * @param  array<string, mixed>  $payment
     */
    protected function paid(CartContract $cart, array $payment): RedirectResponse
    {
        $order = $this->orders->placeOrder($cart, $payment);

        session()->forget(self::INTENT_KEY);

        return $this->orderPlaced($order);
    }

    /**
     * Send the customer to the order success page.
     */
    protected function orderPlaced(Order $order): RedirectResponse
    {
        session()->flash('order_id', $order->id);

        return redirect()->route('shop.checkout.onepage.success');
    }

    /**
     * Payment declined: let the customer try again on the payment page.
     */
    protected function retry(string $message): RedirectResponse
    {
        session()->flash('error', $message);

        return redirect()->route('moyasar.pay');
    }

    /**
     * Payment cannot be used: back to the cart.
     */
    protected function failed(string $message): RedirectResponse
    {
        session()->forget(self::INTENT_KEY);

        session()->flash('error', $message);

        return redirect()->route('shop.checkout.cart.index');
    }
}
