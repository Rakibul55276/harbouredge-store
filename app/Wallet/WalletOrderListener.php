<?php

namespace App\Wallet;

use Webkul\Sales\Contracts\Order;
use Webkul\Sales\Contracts\Refund;
use Webkul\Sales\Repositories\InvoiceRepository;
use Webkul\Sales\Repositories\OrderTransactionRepository;

/**
 * Charges wallet orders to the customer's store credit and returns refunds of them to it.
 */
class WalletOrderListener
{
    /**
     * Create a new listener instance.
     */
    public function __construct(
        protected Wallet $wallet,
        protected InvoiceRepository $invoiceRepository,
        protected OrderTransactionRepository $orderTransactionRepository,
    ) {}

    /**
     * Spend the credit and invoice the order as paid.
     *
     * It runs inside the order's database transaction, so a balance that no longer covers the
     * order stops the order from being created.
     *
     * @throws InsufficientBalance
     */
    public function placed(Order $order): void
    {
        if ($order->payment?->method !== 'wallet') {
            return;
        }

        if (! $order->customer_id) {
            throw new InsufficientBalance(trans('shop::app.harbouredge.wallet.sign-in'));
        }

        $balance = $this->wallet->balance($order->customer_id);

        if ($balance + 0.001 < (float) $order->base_grand_total) {
            throw new InsufficientBalance(trans('shop::app.harbouredge.wallet.checkout-short-by', [
                'balance' => core()->formatBasePrice($balance),
                'missing' => core()->formatBasePrice(round((float) $order->base_grand_total - $balance, 2)),
            ]));
        }

        $this->wallet->debit(
            $order->customer_id,
            (float) $order->base_grand_total,
            WalletTransaction::ORDER,
            trans('shop::app.harbouredge.wallet.order-reason', ['order' => $order->increment_id]),
            $order->id,
        );

        $items = [];

        foreach ($order->items()->get() as $item) {
            if ($item->qty_to_invoice > 0) {
                $items[$item->id] = $item->qty_to_invoice;
            }
        }

        $invoice = $items ? $this->invoiceRepository->create([
            'order_id' => $order->id,
            'invoice' => ['items' => $items],
        ]) : null;

        $this->orderTransactionRepository->create([
            'transaction_id' => 'wallet-'.$order->increment_id,
            'status' => 'paid',
            'type' => 'wallet',
            'payment_method' => 'wallet',
            'amount' => $order->base_grand_total,
            'order_id' => $order->id,
            'invoice_id' => $invoice?->id,
            'data' => json_encode(['source' => 'wallet']),
        ]);
    }

    /**
     * Put the refunded amount of a wallet order back into the wallet.
     */
    public function refunded(Refund $refund): void
    {
        $order = $refund->order;

        if ($order?->payment?->method !== 'wallet' || ! $order->customer_id) {
            return;
        }

        $this->wallet->credit(
            $order->customer_id,
            (float) $refund->base_grand_total,
            WalletTransaction::REFUND,
            trans('shop::app.harbouredge.wallet.refund-reason', ['order' => $order->increment_id]),
            $order->id,
        );
    }
}
