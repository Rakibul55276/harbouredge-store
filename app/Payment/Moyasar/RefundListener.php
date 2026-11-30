<?php

namespace App\Payment\Moyasar;

use Illuminate\Http\Client\RequestException;
use RuntimeException;
use Webkul\Sales\Contracts\Refund;
use Webkul\Sales\Repositories\OrderTransactionRepository;

/**
 * Sends refunds created in the admin panel to Moyasar.
 *
 * It runs inside the refund's database transaction, so if Moyasar rejects the refund the
 * exception rolls the store-side refund back and the admin sees the error.
 */
class RefundListener
{
    /**
     * Create a new listener instance.
     */
    public function __construct(
        protected MoyasarClient $client,
        protected OrderTransactionRepository $orderTransactionRepository,
    ) {}

    /**
     * Handle the sales.refund.save.after event.
     */
    public function handle(Refund $refund): void
    {
        if ($refund->order->payment?->method !== 'moyasar') {
            return;
        }

        $transaction = $this->orderTransactionRepository->findOneWhere([
            'order_id' => $refund->order_id,
            'payment_method' => 'moyasar',
        ]);

        if (! $transaction) {
            throw new RuntimeException(trans('shop::app.harbouredge.moyasar.refund-no-transaction'));
        }

        try {
            $this->client->refund($transaction->transaction_id, (int) round($refund->grand_total * 100));
        } catch (RequestException $e) {
            throw new RuntimeException(trans('shop::app.harbouredge.moyasar.refund-failed', [
                'message' => $e->response?->json('message') ?? $e->getMessage(),
            ]), 0, $e);
        }
    }
}
