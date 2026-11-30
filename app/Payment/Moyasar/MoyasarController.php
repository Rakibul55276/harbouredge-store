<?php

namespace App\Payment\Moyasar;

use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Webkul\Checkout\Facades\Cart;
use Webkul\Sales\Contracts\Order;
use Webkul\Sales\Repositories\InvoiceRepository;
use Webkul\Sales\Repositories\OrderRepository;
use Webkul\Sales\Repositories\OrderTransactionRepository;
use Webkul\Sales\Transformers\OrderResource;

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
    public function __construct(
        protected OrderRepository $orderRepository,
        protected InvoiceRepository $invoiceRepository,
        protected OrderTransactionRepository $orderTransactionRepository,
        protected MoyasarClient $client,
    ) {}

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
            'amount' => $this->toHalalas($cart->grand_total),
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

        if ($order = $this->orderRepository->findOneWhere(['cart_id' => $cartId])) {
            return $this->orderPlaced($order);
        }

        $cart = Cart::getCart();

        if (! $cart || $cart->id !== $cartId) {
            return $this->failed(trans('shop::app.harbouredge.moyasar.not-started'));
        }

        try {
            $payment = $this->client->fetchPayment($paymentId);
        } catch (RequestException $e) {
            Log::warning('Moyasar payment lookup failed', ['payment_id' => $paymentId, 'status' => $e->response?->status()]);

            return $this->retry(trans('shop::app.harbouredge.moyasar.verify-failed'));
        }

        if (! in_array($payment['status'] ?? null, ['paid', 'captured'], true)) {
            return $this->retry($payment['source']['message'] ?? trans('shop::app.harbouredge.moyasar.declined'));
        }

        $matches = ($payment['amount'] ?? null) === $this->toHalalas($cart->grand_total)
            && strtoupper($payment['currency'] ?? '') === strtoupper($cart->cart_currency_code)
            && (string) ($payment['metadata']['cart_id'] ?? '') === (string) $cart->id;

        if (! $matches) {
            Log::error('Moyasar payment does not match cart', ['payment_id' => $paymentId, 'cart_id' => $cart->id]);

            return $this->failed(trans('shop::app.harbouredge.moyasar.mismatch'));
        }

        $order = $this->orderRepository->create((new OrderResource($cart))->jsonSerialize());

        $this->markPaid($order, $payment);

        Cart::deActivateCart();

        session()->forget(self::INTENT_KEY);

        return $this->orderPlaced($order);
    }

    /**
     * Invoice the order and record the Moyasar transaction (used later for refunds).
     *
     * @param  array<string, mixed>  $payment
     */
    protected function markPaid(Order $order, array $payment): void
    {
        $order = $this->orderRepository->update(['status' => 'processing'], $order->id);

        $invoice = null;

        if ($order->canInvoice()) {
            $items = [];

            foreach ($order->items as $item) {
                $items[$item->id] = $item->qty_to_invoice;
            }

            $invoice = $this->invoiceRepository->create([
                'order_id' => $order->id,
                'invoice' => ['items' => $items],
            ]);
        }

        $this->orderTransactionRepository->create([
            'transaction_id' => $payment['id'],
            'status' => $payment['status'],
            'type' => $payment['source']['type'] ?? 'moyasar',
            'payment_method' => 'moyasar',
            'amount' => $payment['amount'] / 100,
            'order_id' => $order->id,
            'invoice_id' => $invoice?->id,
            'data' => json_encode([
                'id' => $payment['id'],
                'status' => $payment['status'],
                'amount' => $payment['amount'],
                'currency' => $payment['currency'],
                'source_type' => $payment['source']['type'] ?? null,
                'company' => $payment['source']['company'] ?? null,
                'reference' => $payment['source']['reference_number'] ?? null,
            ]),
        ]);
    }

    /**
     * Convert a SAR amount to halalas.
     */
    protected function toHalalas(float|string $amount): int
    {
        return (int) round(((float) $amount) * 100);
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
