<?php

namespace App\Location;

use Illuminate\Support\Facades\Cache;
use Webkul\Sales\Contracts\Order;
use Webkul\Sales\Repositories\OrderCommentRepository;

/**
 * The exact delivery spot a customer confirmed on the map at checkout.
 *
 * It is held against the cart until the order is placed, then saved as an order comment so the team can
 * open it in Google Maps from the order page.
 */
class DeliveryLocations
{
    /**
     * Comments that start with this hold the confirmed spot.
     */
    public const PREFIX = 'Delivery location: ';

    /**
     * Create a new instance.
     */
    public function __construct(protected OrderCommentRepository $orderCommentRepository) {}

    /**
     * Remember the confirmed spot for a cart.
     */
    public function rememberForCart(int $cartId, float $lat, float $lng, ?int $accuracy, bool $confirmed): array
    {
        $location = [
            'lat' => round($lat, 7),
            'lng' => round($lng, 7),
            'accuracy' => $accuracy,
            'confirmed' => $confirmed,
        ];

        Cache::put($this->key($cartId), $location, now()->addDays(14));

        return $location;
    }

    /**
     * Save the cart's spot on the order that was just placed.
     */
    public function attachToOrder(Order $order): void
    {
        if (! $order->cart_id || ! ($location = Cache::pull($this->key($order->cart_id)))) {
            return;
        }

        $parts = [$location['lat'].','.$location['lng']];

        if ($location['accuracy']) {
            $parts[] = '±'.$location['accuracy'].' m';
        }

        $parts[] = $location['confirmed'] ? 'pin confirmed by customer' : 'GPS only';

        $this->orderCommentRepository->create([
            'order_id' => $order->id,
            'comment' => self::PREFIX.implode(' · ', $parts),
            'customer_notified' => 0,
        ]);
    }

    /**
     * The spot saved on an order, or null.
     *
     * @return array{lat: float, lng: float, detail: string, maps_url: string}|null
     */
    public function forOrder(Order $order): ?array
    {
        $comment = $order->comments
            ->first(fn ($comment) => str_starts_with((string) $comment->comment, self::PREFIX));

        if (! $comment || ! preg_match('/^(-?\d+(?:\.\d+)?),(-?\d+(?:\.\d+)?)(.*)$/', substr($comment->comment, strlen(self::PREFIX)), $match)) {
            return null;
        }

        return [
            'lat' => (float) $match[1],
            'lng' => (float) $match[2],
            'detail' => trim($match[3], ' ·'),
            'maps_url' => 'https://www.google.com/maps/search/?api=1&query='.$match[1].','.$match[2],
        ];
    }

    /**
     * Cache key for a cart's spot.
     */
    protected function key(int $cartId): string
    {
        return 'harbouredge.delivery-location.'.$cartId;
    }
}
