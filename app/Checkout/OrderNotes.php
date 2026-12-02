<?php

namespace App\Checkout;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Webkul\Sales\Contracts\Order;
use Webkul\Sales\Repositories\OrderCommentRepository;

/**
 * The optional note a customer writes at checkout.
 *
 * It is held against the cart until the order is placed, then saved as an order comment so the team sees
 * it in the admin's order comments.
 */
class OrderNotes
{
    /**
     * Comments that start with this are customer notes rather than staff comments.
     */
    public const PREFIX = 'Customer note: ';

    /**
     * Longest note accepted.
     */
    public const MAX_LENGTH = 500;

    /**
     * Create a new instance.
     */
    public function __construct(protected OrderCommentRepository $orderCommentRepository) {}

    /**
     * Remember the note for a cart, or forget it when empty.
     */
    public function rememberForCart(int $cartId, ?string $note): void
    {
        $note = Str::limit(trim((string) $note), self::MAX_LENGTH, '');

        if ($note === '') {
            Cache::forget($this->key($cartId));

            return;
        }

        Cache::put($this->key($cartId), $note, now()->addDays(14));
    }

    /**
     * The note waiting for a cart, if any.
     */
    public function forCart(int $cartId): ?string
    {
        return Cache::get($this->key($cartId));
    }

    /**
     * Save the cart's note on the order that was just placed.
     */
    public function attachToOrder(Order $order): void
    {
        if (! $order->cart_id || ! ($note = Cache::pull($this->key($order->cart_id)))) {
            return;
        }

        $this->orderCommentRepository->create([
            'order_id' => $order->id,
            'comment' => self::PREFIX.$note,
            'customer_notified' => 0,
        ]);
    }

    /**
     * The customer's own note on an order, without the prefix.
     */
    public function forOrder(Order $order): ?string
    {
        $comment = $order->comments
            ->first(fn ($comment) => str_starts_with((string) $comment->comment, self::PREFIX));

        return $comment ? Str::after($comment->comment, self::PREFIX) : null;
    }

    /**
     * Cache key for a cart's note.
     */
    protected function key(int $cartId): string
    {
        return 'harbouredge.order-note.'.$cartId;
    }
}
