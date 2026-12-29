<?php

namespace App\Orders;

use App\Checkout\OrderNotes;
use Webkul\Sales\Contracts\Order;

/**
 * Where an order stands and how it got there, in the words a customer understands.
 *
 * Bagisto keeps no status history, so the steps come from what the order already records: when it
 * was placed, its first invoice (payment confirmed), its shipments (with carrier and tracking number),
 * the team's "Mark as delivered" (see Deliveries) and its final status (cancelled or refunded). A
 * paid, shipped order stays "shipped" until it is marked delivered.
 */
class OrderTimeline
{
    /**
     * Create a new instance.
     */
    public function __construct(
        protected OrderNotes $orderNotes,
        protected Deliveries $deliveries,
    ) {}

    /**
     * Current status, steps and tracking for an order.
     *
     * @return array<string, mixed>
     */
    public function for(Order $order): array
    {
        $invoice = $order->invoices->sortBy('created_at')->first();

        $shipments = $order->shipments->sortBy('created_at')->values();

        $deliveredAt = $this->deliveries->deliveredAt($order);

        $status = $this->status($order, (bool) $invoice, $shipments->isNotEmpty(), (bool) $deliveredAt);

        return [
            'status' => $status,
            'status_label' => trans('shop::app.harbouredge.tracking.status.'.$status),
            'steps' => $this->steps($order, $status, $invoice?->created_at, $shipments->first()?->created_at, $deliveredAt),
            'shipments' => $shipments->map(fn ($shipment) => [
                'carrier' => $shipment->carrier_title ?: null,
                'track_number' => $shipment->track_number ?: null,
                'date' => $this->date($shipment->created_at),
            ])->all(),
            'note' => $this->orderNotes->forOrder($order),
        ];
    }

    /**
     * The one word that describes the order now.
     */
    public function status(Order $order, bool $invoiced, bool $shipped, bool $delivered = false): string
    {
        return match (true) {
            $order->status === 'canceled' => 'canceled',
            $order->status === 'closed' => 'refunded',
            $delivered => 'delivered',
            $shipped => 'shipped',
            $order->status === 'completed' => 'delivered',
            $invoiced || $order->status === 'processing' => 'confirmed',
            $order->status === 'pending_payment' => 'awaiting_payment',
            default => 'received',
        };
    }

    /**
     * The steps of the order, each done or still to come.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function steps(Order $order, string $status, $confirmedAt, $shippedAt, $deliveredAt = null): array
    {
        $steps = [['key' => 'received', 'done' => true, 'date' => $this->date($order->created_at)]];

        if (in_array($status, ['canceled', 'refunded'])) {
            $steps[] = ['key' => $status, 'done' => true, 'date' => $this->date($order->updated_at)];
        } else {
            $rank = array_search($status, ['received', 'awaiting_payment', 'confirmed', 'shipped', 'delivered']);

            $steps[] = ['key' => 'confirmed', 'done' => $rank >= 2, 'date' => $this->date($confirmedAt)];
            $steps[] = ['key' => 'shipped', 'done' => $rank >= 3, 'date' => $this->date($shippedAt)];
            $steps[] = ['key' => 'delivered', 'done' => $rank >= 4, 'date' => $status === 'delivered' ? $this->date($deliveredAt ?? $order->updated_at) : null];
        }

        return array_map(fn ($step) => $step + ['label' => trans('shop::app.harbouredge.tracking.step.'.$step['key'])], $steps);
    }

    /**
     * A date as the customer reads it, or null when the step has not happened.
     */
    protected function date($value): ?string
    {
        return $value ? core()->formatDate($value, 'd M Y, h:i A') : null;
    }
}
