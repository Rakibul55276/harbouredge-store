<?php

namespace App\Shipping\Saudi;

/**
 * Works out the delivery price and time for a Saudi region from the admin settings.
 *
 * Zone A and zone B each list their regions; every other region falls into zone C.
 */
class ShippingZones
{
    /**
     * Admin config prefix of the delivery carrier.
     */
    protected const CONFIG = 'sales.carriers.hedelivery.';

    /**
     * Zone letter ("a", "b" or "c") for a region.
     */
    public function zoneFor(string $region): string
    {
        foreach (['a', 'b'] as $zone) {
            if (in_array($region, $this->regionsOf($zone), true)) {
                return $zone;
            }
        }

        return 'c';
    }

    /**
     * Delivery quote for a region and an order subtotal (VAT inclusive).
     *
     * @return array<string, mixed>
     */
    public function quote(string $region, float $subtotal = 0): array
    {
        $zone = $this->zoneFor($region);

        $threshold = (float) $this->config('free_threshold');

        $free = $threshold > 0 && $subtotal >= $threshold;

        $rate = $free ? 0.0 : (float) $this->config("zone_{$zone}_rate");

        return [
            'region' => $region,
            'zone' => $zone,
            'rate' => $rate,
            'formatted_rate' => core()->formatPrice(core()->convertPrice($rate)),
            'days' => (string) $this->config("zone_{$zone}_days"),
            'free' => $free,
            'free_threshold' => $threshold,
            'formatted_free_threshold' => core()->formatPrice(core()->convertPrice($threshold)),
        ];
    }

    /**
     * Quotes for every region, used by the delivery estimate widget.
     *
     * @return array<string, array<string, mixed>>
     */
    public function allQuotes(float $subtotal = 0): array
    {
        $quotes = [];

        foreach (SaudiRegions::codes() as $region) {
            $quotes[$region] = $this->quote($region, $subtotal);
        }

        return $quotes;
    }

    /**
     * How far a subtotal is from free delivery, for the progress bar in the cart.
     *
     * @return array<string, mixed>
     */
    public function freeDeliveryProgress(float $subtotal): array
    {
        $threshold = (float) $this->config('free_threshold');

        $remaining = max(0.0, $threshold - $subtotal);

        return [
            'enabled' => $threshold > 0,
            'reached' => $threshold > 0 && $remaining <= 0,
            'percent' => $threshold > 0 ? (int) min(100, floor($subtotal / $threshold * 100)) : 0,
            'formatted_remaining' => core()->formatPrice(core()->convertPrice($remaining)),
            'formatted_threshold' => core()->formatPrice(core()->convertPrice($threshold)),
        ];
    }

    /**
     * Regions configured for zone A or B.
     *
     * @return array<int, string>
     */
    protected function regionsOf(string $zone): array
    {
        $regions = $this->config("zone_{$zone}_regions") ?? '';

        return is_array($regions) ? $regions : array_filter(explode(',', $regions));
    }

    /**
     * Read a delivery carrier setting.
     */
    protected function config(string $field): mixed
    {
        return core()->getConfigData(self::CONFIG.$field);
    }
}
