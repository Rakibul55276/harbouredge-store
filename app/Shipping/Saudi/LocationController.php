<?php

namespace App\Shipping\Saudi;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;
use Webkul\Checkout\Facades\Cart;

/**
 * Turns the customer's browser location into a Saudi address, and gives delivery quotes.
 *
 * Reverse geocoding uses Google's Geocoding API when a key is set in admin (street level, coordinates
 * rounded to about 1 m for caching), and otherwise OpenStreetMap Nominatim with a proper User-Agent, as
 * its usage policy asks. The lookup itself stores nothing; the confirmed pin is saved separately.
 */
class LocationController extends Controller
{
    /**
     * Reverse geocode coordinates into region, city, district and postcode.
     */
    public function reverse(Request $request): JsonResponse
    {
        $data = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $locale = app()->getLocale() === 'ar' ? 'ar' : 'en';

        $googleKey = trim((string) core()->getConfigData('sales.checkout.harbouredge_maps.server_key'));

        $place = $googleKey !== ''
            ? $this->fromGoogle((float) $data['lat'], (float) $data['lng'], $locale, $googleKey)
            : null;

        $place ??= $this->fromOpenStreetMap((float) $data['lat'], (float) $data['lng'], $locale);

        if ($place === false) {
            return response()->json(['message' => trans('shop::app.harbouredge.shipping.locate-failed')], 503);
        }

        if (($place['country'] ?? null) !== 'SA') {
            return response()->json(['message' => trans('shop::app.harbouredge.shipping.outside-saudi')], 422);
        }

        $region = $place['state'];

        $quote = $region
            ? app(ShippingZones::class)->quote($region, $this->cartSubtotal())
            : null;

        return response()->json([
            'country' => 'SA',
            'state' => $region,
            'state_name' => $region ? SaudiRegions::name($region) : null,
            'city' => SaudiRegions::normaliseCity($place['city']),
            'district' => $place['district'],
            'street' => $place['street'],
            'postcode' => preg_match('/^\d{5}$/', (string) $place['postcode']) ? $place['postcode'] : null,
            'formatted' => $place['formatted'] ?? null,
            'source' => $place['source'],
            'quote' => $quote,
        ]);
    }

    /**
     * Street-level address from Google's Geocoding API, or null to fall back to OpenStreetMap.
     */
    protected function fromGoogle(float $lat, float $lng, string $locale, string $key): ?array
    {
        $lat = round($lat, 5);

        $lng = round($lng, 5);

        try {
            $response = Cache::remember("he-geo-g:{$locale}:{$lat}:{$lng}", now()->addDays(30), function () use ($lat, $lng, $locale, $key) {
                $json = Http::timeout(8)
                    ->get('https://maps.googleapis.com/maps/api/geocode/json', [
                        'latlng' => $lat.','.$lng,
                        'language' => $locale,
                        'key' => $key,
                    ])
                    ->throw()
                    ->json();

                if (($json['status'] ?? '') !== 'OK') {
                    throw new RuntimeException((string) ($json['status'] ?? 'error'));
                }

                return $json;
            });
        } catch (Throwable $exception) {
            Log::warning('HarbourEdge Google geocoding failed', ['error' => $exception->getMessage()]);

            return null;
        }

        $parts = [];

        foreach ($response['results'] ?? [] as $result) {
            foreach ($result['address_components'] ?? [] as $component) {
                foreach ($component['types'] ?? [] as $type) {
                    $parts[$type] ??= $component;
                }
            }
        }

        $long = fn (string $type) => $parts[$type]['long_name'] ?? null;

        return [
            'source' => 'google',
            'country' => strtoupper($parts['country']['short_name'] ?? ''),
            'state' => SaudiRegions::fromName($long('administrative_area_level_1')),
            'city' => $long('locality') ?? $long('administrative_area_level_2'),
            'district' => $long('sublocality_level_1') ?? $long('sublocality') ?? $long('neighborhood'),
            'street' => trim(($long('street_number') ?? '').' '.($long('route') ?? '')) ?: null,
            'postcode' => $long('postal_code'),
            'formatted' => $response['results'][0]['formatted_address'] ?? null,
        ];
    }

    /**
     * Address from OpenStreetMap, used when no Google key is set. False when the lookup failed.
     */
    protected function fromOpenStreetMap(float $lat, float $lng, string $locale): array|false
    {
        $lat = round($lat, 4);

        $lng = round($lng, 4);

        try {
            $result = Cache::remember("he-geo:{$locale}:{$lat}:{$lng}", now()->addDays(30), function () use ($lat, $lng, $locale) {
                return Http::withHeaders([
                    'User-Agent' => 'HarbourEdgeStore/1.0 ('.config('app.url').')',
                    'Accept-Language' => $locale,
                ])
                    ->timeout(8)
                    ->get('https://nominatim.openstreetmap.org/reverse', [
                        'format' => 'jsonv2',
                        'lat' => $lat,
                        'lon' => $lng,
                        'zoom' => 18,
                        'addressdetails' => 1,
                    ])
                    ->throw()
                    ->json();
            });
        } catch (Throwable) {
            return false;
        }

        $address = $result['address'] ?? [];

        return [
            'source' => 'openstreetmap',
            'country' => strtoupper($address['country_code'] ?? ''),
            'state' => SaudiRegions::fromIso($address['ISO3166-2-lvl4'] ?? null),
            'city' => $address['city'] ?? $address['town'] ?? $address['village'] ?? $address['county'] ?? null,
            'district' => $address['suburb'] ?? $address['neighbourhood'] ?? $address['quarter'] ?? null,
            'street' => trim(($address['house_number'] ?? '').' '.($address['road'] ?? '')) ?: null,
            'postcode' => $address['postcode'] ?? null,
            'formatted' => $result['display_name'] ?? null,
        ];
    }

    /**
     * Delivery quotes for every region, for the delivery estimate widget.
     */
    public function quotes(): JsonResponse
    {
        $subtotal = $this->cartSubtotal();

        $zones = app(ShippingZones::class);

        return response()->json([
            'data' => $zones->allQuotes($subtotal),
            'free_delivery' => $zones->freeDeliveryProgress($subtotal),
        ]);
    }

    /**
     * Current cart subtotal (VAT inclusive), 0 when there is no cart.
     */
    protected function cartSubtotal(): float
    {
        $cart = Cart::getCart();

        return (float) ($cart?->sub_total_incl_tax ?? $cart?->sub_total ?? 0);
    }
}
