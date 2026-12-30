<?php

namespace App\Orders;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Webkul\Sales\Contracts\Order;
use Webkul\Sales\Repositories\OrderCommentRepository;

/**
 * Hand-over to the customer, recorded by the team with "Mark as delivered".
 *
 * Bagisto calls an order complete as soon as it is paid and shipped, so delivery is kept as an order
 * comment that starts with a fixed marker: it needs no new table and shows in the admin's order history.
 */
class Deliveries
{
    /**
     * Comments that start with this record the delivery.
     */
    public const PREFIX = 'Delivered: ';

    /**
     * Create a new instance.
     */
    public function __construct(protected OrderCommentRepository $orderCommentRepository) {}

    /**
     * Record that the order reached the customer, once.
     */
    public function markDelivered(Order $order, ?string $note = null): void
    {
        if ($this->deliveredAt($order)) {
            return;
        }

        $note = trim((string) $note);

        $this->orderCommentRepository->create([
            'order_id' => $order->id,
            'comment' => self::PREFIX.now()->format('d M Y, h:i A').($note !== '' ? ' - '.$note : ''),
            'customer_notified' => 0,
        ]);

        $order->unsetRelation('comments');

        Event::dispatch('harbouredge.order.delivered', $order);
    }

    /**
     * When the order was marked delivered, or null.
     */
    public function deliveredAt(Order $order): ?Carbon
    {
        $comment = $order->comments
            ->first(fn ($comment) => str_starts_with((string) $comment->comment, self::PREFIX));

        return $comment ? Carbon::parse($comment->created_at) : null;
    }
}
