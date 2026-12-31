<?php

namespace App\Location;

use Illuminate\Support\Facades\Cache;
use Webkul\Sales\Contracts\Order;
use Webkul\Sales\Repositories\OrderCommentRepository;

/**
 * The exact delivery spot and Saudi National Address a customer gave at checkout.
 *
 * Both are held against the cart until the order is placed, then saved as order comments so the team
 * can open the spot in Google Maps from the order page. Signed-in customers also keep them as saved
 * locations for next time.
 */
class DeliveryLocations
{
    /**
     * Comments that start with this hold the confirmed spot.
     */
    public const PREFIX = 'Delivery location: ';

    /**
     * Comments that start with this hold the National Address.
     */
    public const NATIONAL_PREFIX = 'National address: ';

    /**
     * Create a new instance.
     */
    public function __construct(
        protected OrderCommentRepository $orderCommentRepository,
        protected CustomerLocationRepository $customerLocationRepository,
    ) {}

    /**
     * Remember the confirmed spot for a cart, keeping any National Address already given.
     */
    public function rememberForCart(int $cartId, float $lat, float $lng, ?int $accuracy, bool $confirmed): array
    {
        return $this->merge($cartId, [
            'lat' => round($lat, 7),
            'lng' => round($lng, 7),
            'accuracy' => $accuracy,
            'confirmed' => $confirmed,
        ]);
    }

    /**
     * Remember the National Address for a cart, keeping any spot already given.
     */
    public function rememberNationalForCart(int $cartId, array $national): array
    {
        return $this->merge($cartId, ['national' => NationalAddress::clean($national)]);
    }

    /**
     * Forget the cart's spot and National Address, when the customer switches to another address.
     */
    public function forgetForCart(int $cartId): void
    {
        Cache::forget($this->key($cartId));
    }

    /**
     * What the cart holds so far.
     */
    public function forCart(int $cartId): array
    {
        return Cache::get($this->key($cartId), []);
    }

    /**
     * Save the cart's spot and National Address on the order that was just placed.
     */
    public function attachToOrder(Order $order): void
    {
        if (! $order->cart_id || ! ($saved = Cache::pull($this->key($order->cart_id)))) {
            return;
        }

        if (isset($saved['lat'], $saved['lng'])) {
            $parts = [$saved['lat'].','.$saved['lng']];

            if (! empty($saved['accuracy'])) {
                $parts[] = '±'.$saved['accuracy'].' m';
            }

            $parts[] = ! empty($saved['confirmed']) ? 'pin confirmed by customer' : 'GPS only';

            $this->comment($order, self::PREFIX.implode(' · ', $parts));
        }

        $national = $saved['national'] ?? [];

        if (array_filter($national)) {
            $this->comment($order, self::NATIONAL_PREFIX.NationalAddress::describe($national));
        }

        if ($order->customer_id) {
            $this->customerLocationRepository->remember($order->customer_id, $saved, $order->shipping_address ?? $order->billing_address);
        }
    }

    /**
     * The spot and National Address saved on an order, or null.
     *
     * @return array{lat: ?float, lng: ?float, detail: string, maps_url: ?string, national: ?string}|null
     */
    public function forOrder(Order $order): ?array
    {
        $text = fn (string $prefix) => optional($order->comments
            ->first(fn ($comment) => str_starts_with((string) $comment->comment, $prefix)))->comment;

        $spot = $text(self::PREFIX);

        $national = $text(self::NATIONAL_PREFIX);

        if (! $spot && ! $national) {
            return null;
        }

        $match = [];

        if ($spot) {
            preg_match('/^(-?\d+(?:\.\d+)?),(-?\d+(?:\.\d+)?)(.*)$/', substr($spot, strlen(self::PREFIX)), $match);
        }

        return [
            'lat' => isset($match[1]) ? (float) $match[1] : null,
            'lng' => isset($match[2]) ? (float) $match[2] : null,
            'detail' => isset($match[3]) ? trim($match[3], ' ·') : '',
            'maps_url' => isset($match[1]) ? 'https://www.google.com/maps/search/?api=1&query='.$match[1].','.$match[2] : null,
            'national' => $national ? substr($national, strlen(self::NATIONAL_PREFIX)) : null,
        ];
    }

    /**
     * Add an internal comment to the order.
     */
    protected function comment(Order $order, string $text): void
    {
        $this->orderCommentRepository->create([
            'order_id' => $order->id,
            'comment' => $text,
            'customer_notified' => 0,
        ]);
    }

    /**
     * Combine new details with what the cart already holds.
     */
    protected function merge(int $cartId, array $details): array
    {
        $saved = array_merge($this->forCart($cartId), $details);

        Cache::put($this->key($cartId), $saved, now()->addDays(14));

        return $saved;
    }

    /**
     * Cache key for a cart's details.
     */
    protected function key(int $cartId): string
    {
        return 'harbouredge.delivery-location.'.$cartId;
    }
}
