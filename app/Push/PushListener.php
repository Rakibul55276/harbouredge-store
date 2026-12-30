<?php

namespace App\Push;

use App\Wallet\Wallet;
use App\Wallet\WalletTransaction;
use Webkul\Sales\Contracts\Order;
use Webkul\Sales\Contracts\Shipment;

/**
 * Sends the customer a push notification when their order moves on or their wallet changes.
 */
class PushListener
{
    /**
     * Order statuses worth a notification, mapped to their message.
     */
    protected const STATUS_MESSAGES = [
        'processing' => 'order-processing',
        'canceled' => 'order-canceled',
        'closed' => 'order-closed',
    ];

    /**
     * Each order's status before the current update, by order id.
     *
     * @var array<int, string>
     */
    protected array $before = [];

    /**
     * Orders placed in this request, so their first status change does not send a second message.
     *
     * @var array<int, bool>
     */
    protected array $placed = [];

    /**
     * Create a new instance.
     */
    public function __construct(
        protected Notifier $notifier,
        protected Wallet $wallet,
    ) {}

    /**
     * A new order was placed.
     */
    public function placed(Order $order): void
    {
        $this->placed[$order->id] = true;

        $this->notifier->toCustomer($order->customer_id, 'order-placed', ['number' => $order->increment_id], $this->orderData($order));
    }

    /**
     * Remember the status before it changes.
     */
    public function statusChanging(Order $order): void
    {
        $this->before[$order->id] = (string) $order->getOriginal('status', $order->status);
    }

    /**
     * Tell the customer when the status really changed.
     */
    public function statusChanged(Order $order): void
    {
        $before = $this->before[$order->id] ?? null;

        unset($this->before[$order->id]);

        $message = self::STATUS_MESSAGES[$order->status] ?? null;

        if (! $message || $before === $order->status || ($order->status === 'processing' && isset($this->placed[$order->id]))) {
            return;
        }

        $this->notifier->toCustomer($order->customer_id, $message, ['number' => $order->increment_id], $this->orderData($order));
    }

    /**
     * The order was shipped.
     */
    public function shipped(Shipment $shipment): void
    {
        $order = $shipment->order;

        $tracking = trim(($shipment->carrier_title ?? '').' '.($shipment->track_number ?? ''));

        $this->notifier->toCustomer(
            $order->customer_id,
            $tracking !== '' ? 'order-shipped-tracking' : 'order-shipped',
            ['number' => $order->increment_id, 'tracking' => $tracking],
            $this->orderData($order),
        );
    }

    /**
     * The team marked the order delivered.
     */
    public function delivered(Order $order): void
    {
        $this->notifier->toCustomer($order->customer_id, 'order-delivered', ['number' => $order->increment_id], $this->orderData($order));
    }

    /**
     * Credit was added to or taken from the wallet. Spending on an order is covered by the order message.
     */
    public function walletChanged(WalletTransaction $transaction): void
    {
        if ($transaction->type === WalletTransaction::ORDER) {
            return;
        }

        $message = match ($transaction->type) {
            WalletTransaction::REFUND => 'wallet-refund',
            WalletTransaction::DEBIT => 'wallet-debit',
            default => 'wallet-credit',
        };

        $this->notifier->toCustomer($transaction->customer_id, $message, [
            'amount' => core()->formatBasePrice(abs($transaction->amount)),
            'balance' => core()->formatBasePrice($this->wallet->balance($transaction->customer_id)),
        ], ['type' => 'wallet']);
    }

    /**
     * What the app needs to open the order when the notification is tapped.
     */
    protected function orderData(Order $order): array
    {
        return ['type' => 'order', 'order_id' => $order->id];
    }
}
