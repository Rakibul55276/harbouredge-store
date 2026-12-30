<?php

namespace App\Location;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * The Saudi National Address: short address (4 letters + 4 digits), building and additional numbers,
 * with an optional lookup through Saudi Post's National Address API.
 */
class NationalAddress
{
    /**
     * Admin setting holding the Saudi Post API subscription key.
     */
    public const KEY_CONFIG = 'sales.checkout.harbouredge_maps.spl_key';

    /**
     * Keep only well-formed parts, in a fixed shape.
     *
     * @return array{short_address: ?string, building_number: ?string, additional_number: ?string}
     */
    public static function clean(array $national): array
    {
        $digits = fn ($value) => preg_replace('/\D+/', '', strtr((string) $value, '٠١٢٣٤٥٦٧٨٩', '0123456789'));

        $short = strtoupper(preg_replace('/[^A-Za-z0-9]+/', '', strtr((string) ($national['short_address'] ?? ''), '٠١٢٣٤٥٦٧٨٩', '0123456789')));

        $building = $digits($national['building_number'] ?? '');

        $additional = $digits($national['additional_number'] ?? '');

        return [
            'short_address' => preg_match('/^[A-Z]{4}\d{4}$/', $short) ? $short : null,
            'building_number' => preg_match('/^\d{4}$/', $building) ? $building : null,
            'additional_number' => preg_match('/^\d{4}$/', $additional) ? $additional : null,
        ];
    }

    /**
     * One line for the order page, e.g. "RRRD2929 · Building 2929 · Additional 7788".
     */
    public static function describe(array $national): string
    {
        return implode(' · ', array_filter([
            $national['short_address'] ?? null,
            ! empty($national['building_number']) ? 'Building '.$national['building_number'] : null,
            ! empty($national['additional_number']) ? 'Additional '.$national['additional_number'] : null,
        ]));
    }

    /**
     * Whether the Saudi Post lookup is set up.
     */
    public function canLookUp(): bool
    {
        return trim((string) core()->getConfigData(self::KEY_CONFIG)) !== '';
    }

    /**
     * Full address for a short address from Saudi Post, or null when it is unknown or the lookup failed.
     */
    public function lookUp(string $shortAddress, string $locale = 'en'): ?array
    {
        $short = self::clean(['short_address' => $shortAddress])['short_address'];

        $key = trim((string) core()->getConfigData(self::KEY_CONFIG));

        if (! $short || $key === '') {
            return null;
        }

        try {
            $json = Cache::remember("he-na:{$locale}:{$short}", now()->addDays(30), fn () => Http::withHeaders(['api_key' => $key])
                ->timeout(8)
                ->get('https://apina.address.gov.sa/NationalAddress/NationalAddressByShortAddress/NationalAddressByShortAddress', [
                    'format' => 'json',
                    'language' => $locale === 'ar' ? 'A' : 'E',
                    'page' => 1,
                    'encode' => 'utf8',
                    'shortaddress' => $short,
                ])
                ->throw()
                ->json());
        } catch (Throwable $exception) {
            Log::warning('HarbourEdge National Address lookup failed', ['error' => $exception->getMessage()]);

            return null;
        }

        $address = $json['Addresses'][0] ?? $json['addresses'][0] ?? null;

        if (! is_array($address)) {
            return null;
        }

        $field = fn (string ...$names) => collect($names)->map(fn ($name) => $address[$name] ?? null)->first(fn ($value) => filled($value));

        $lat = $lng = null;

        if (preg_match('/(-?\d+(?:\.\d+)?)[\s,]+(-?\d+(?:\.\d+)?)/', (string) $field('ObjLatLng', 'Geocode'), $point)) {
            [$lat, $lng] = [(float) $point[1], (float) $point[2]];
        }

        return [
            'short_address' => $short,
            'building_number' => (string) $field('BuildingNumber'),
            'additional_number' => (string) $field('AdditionalNumber'),
            'street' => $field('Street', 'StreetName'),
            'district' => $field('District', 'DistrictName'),
            'city' => $field('City', 'CityName'),
            'region_name' => $field('RegionName', 'Region'),
            'postcode' => (string) $field('PostCode', 'ZipCode'),
            'lat' => $lat,
            'lng' => $lng,
        ];
    }
}
