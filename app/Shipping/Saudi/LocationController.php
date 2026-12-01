<?php

namespace App\Shipping\Saudi;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;
use Webkul\Checkout\Facades\Cart;

/**
 * Turns the customer's browser location into a Saudi address, and gives delivery quotes.
 *
 * Reverse geocoding uses OpenStreetMap Nominatim through the server (with caching and a proper
 * User-Agent, as its usage policy asks). Coordinates are rounded to about 100 m and never stored.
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

        $lat = round((float) $data['lat'], 3);

        $lng = round((float) $data['lng'], 3);

        $locale = app()->getLocale() === 'ar' ? 'ar' : 'en';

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
            return response()->json(['message' => trans('shop::app.harbouredge.shipping.locate-failed')], 503);
        }

        $address = $result['address'] ?? [];

        if (strtolower($address['country_code'] ?? '') !== 'sa') {
            return response()->json(['message' => trans('shop::app.harbouredge.shipping.outside-saudi')], 422);
        }

        $region = SaudiRegions::fromIso($address['ISO3166-2-lvl4'] ?? null);

        $quote = $region
            ? app(ShippingZones::class)->quote($region, $this->cartSubtotal())
            : null;

        return response()->json([
            'country' => 'SA',
            'state' => $region,
            'state_name' => $region ? SaudiRegions::name($region) : null,
            'city' => SaudiRegions::normaliseCity($address['city'] ?? $address['town'] ?? $address['village'] ?? $address['county'] ?? null),
            'district' => $address['suburb'] ?? $address['neighbourhood'] ?? $address['quarter'] ?? null,
            'street' => trim(($address['house_number'] ?? '').' '.($address['road'] ?? '')) ?: null,
            'postcode' => preg_match('/^\d{5}$/', $address['postcode'] ?? '') ? $address['postcode'] : null,
            'quote' => $quote,
        ]);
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
