<?php

namespace App\Payment\Moyasar;

use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Log;
use Webkul\Checkout\Contracts\Cart as CartContract;
use Webkul\Checkout\Facades\Cart;
use Webkul\Sales\Contracts\Order;
use Webkul\Sales\Repositories\InvoiceRepository;
use Webkul\Sales\Repositories\OrderRepository;
use Webkul\Sales\Repositories\OrderTransactionRepository;
use Webkul\Sales\Transformers\OrderResource;

/**
 * Verifies a Moyasar payment against a cart and turns it into a paid, invoiced order.
 *
 * Shared by the web checkout (hosted payment form) and the mobile app API (Moyasar SDK).
 */
class MoyasarOrderService
{
    /**
     * The payment was confirmed paid and matches the cart.
     */
    public const PAID = 'paid';

    /**
     * Moyasar could not be reached to confirm the payment.
     */
    public const VERIFY_FAILED = 'verify_failed';

    /**
     * The payment was declined or is not paid.
     */
    public const DECLINED = 'declined';

    /**
     * The payment is for a different amount, currency or cart.
     */
    public const MISMATCH = 'mismatch';

    /**
     * Create a new service instance.
     */
    public function __construct(
        protected MoyasarClient $client,
        protected OrderRepository $orderRepository,
        protected InvoiceRepository $invoiceRepository,
        protected OrderTransactionRepository $orderTransactionRepository,
    ) {}

    /**
     * Convert a SAR amount to halalas.
     */
    public function toHalalas(float|string $amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    /**
     * The order already created for a cart, if any.
     */
    public function existingOrder(int $cartId): ?Order
    {
        return $this->orderRepository->findOneWhere(['cart_id' => $cartId]);
    }

    /**
     * The order already created for a Moyasar payment id, if any.
     */
    public function orderForPayment(string $paymentId): ?Order
    {
        $transaction = $this->orderTransactionRepository->findOneWhere([
            'transaction_id' => $paymentId,
            'payment_method' => 'moyasar',
        ]);

        return $transaction ? $this->orderRepository->find($transaction->order_id) : null;
    }

    /**
     * Fetch the payment from Moyasar and check it is paid for exactly this cart.
     *
     * @return array{result: string, message: ?string, payment: ?array<string, mixed>}
     */
    public function verify(string $paymentId, CartContract $cart): array
    {
        try {
            $payment = $this->client->fetchPayment($paymentId);
        } catch (RequestException $e) {
            Log::warning('Moyasar payment lookup failed', ['payment_id' => $paymentId, 'status' => $e->response?->status()]);

            return ['result' => self::VERIFY_FAILED, 'message' => null, 'payment' => null];
        }

        if (! in_array($payment['status'] ?? null, ['paid', 'captured'], true)) {
            return ['result' => self::DECLINED, 'message' => $payment['source']['message'] ?? null, 'payment' => $payment];
        }

        $matches = ($payment['amount'] ?? null) === $this->toHalalas($cart->grand_total)
            && strtoupper($payment['currency'] ?? '') === strtoupper($cart->cart_currency_code)
            && (string) ($payment['metadata']['cart_id'] ?? '') === (string) $cart->id;

        if (! $matches) {
            Log::error('Moyasar payment does not match cart', ['payment_id' => $paymentId, 'cart_id' => $cart->id]);

            return ['result' => self::MISMATCH, 'message' => null, 'payment' => $payment];
        }

        return ['result' => self::PAID, 'message' => null, 'payment' => $payment];
    }

    /**
     * Create the order from the cart, invoice it, record the transaction and close the cart.
     *
     * @param  array<string, mixed>  $payment
     */
    public function placeOrder(CartContract $cart, array $payment): Order
    {
        Cart::setCart($cart);

        $order = $this->orderRepository->create((new OrderResource($cart))->jsonSerialize());

        $order = $this->markPaid($order, $payment);

        Cart::deActivateCart();

        return $order;
    }

    /**
     * Invoice the order and record the Moyasar transaction (used later for refunds).
     *
     * @param  array<string, mixed>  $payment
     */
    protected function markPaid(Order $order, array $payment): Order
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

        return $order->refresh();
    }
}
