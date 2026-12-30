<?php

namespace App\Location;

use Illuminate\Support\Collection;
use Webkul\Core\Eloquent\Repository;

/**
 * Customers' saved delivery locations, newest first, at most five each.
 */
class CustomerLocationRepository extends Repository
{
    /**
     * How many locations a customer keeps.
     */
    public const KEEP = 5;

    /**
     * Specify the model class name.
     */
    public function model(): string
    {
        return CustomerLocation::class;
    }

    /**
     * The customer's saved locations, most recently used first.
     */
    public function forCustomer(int $customerId): Collection
    {
        return $this->getModel()
            ->where('customer_id', $customerId)
            ->orderByDesc('last_used_at')
            ->limit(self::KEEP)
            ->get();
    }

    /**
     * Save what the customer used on an order, updating the same place when it was used before.
     *
     * The same place is the same short address, or a pin within about 15 m.
     */
    public function remember(int $customerId, array $saved, $address = null): void
    {
        $national = NationalAddress::clean($saved['national'] ?? []);

        $lat = $saved['lat'] ?? null;

        $lng = $saved['lng'] ?? null;

        if (! $lat && ! $national['short_address']) {
            return;
        }

        $street = $address ? trim(implode(', ', array_filter(explode(PHP_EOL, (string) $address->address)))) : null;

        $values = array_filter([
            'lat' => $lat,
            'lng' => $lng,
            'confirmed' => (bool) ($saved['confirmed'] ?? false),
            'short_address' => $national['short_address'],
            'building_number' => $national['building_number'],
            'additional_number' => $national['additional_number'],
            'street' => $street ? mb_substr($street, 0, 191) : null,
            'city' => $address?->city,
            'state' => $address?->state,
            'postcode' => $address?->postcode,
        ], fn ($value) => $value !== null && $value !== '');

        $existing = $this->getModel()
            ->where('customer_id', $customerId)
            ->where(function ($query) use ($national, $lat, $lng) {
                if ($national['short_address']) {
                    $query->orWhere('short_address', $national['short_address']);
                }

                if ($lat && $lng) {
                    $query->orWhere(fn ($near) => $near
                        ->whereBetween('lat', [$lat - 0.00015, $lat + 0.00015])
                        ->whereBetween('lng', [$lng - 0.00015, $lng + 0.00015]));
                }
            })
            ->first();

        $values['last_used_at'] = now();

        if ($existing) {
            $this->update($values, $existing->id);
        } else {
            $this->create(['customer_id' => $customerId] + $values);
        }

        $this->getModel()
            ->where('customer_id', $customerId)
            ->whereNotIn('id', $this->forCustomer($customerId)->pluck('id'))
            ->delete();
    }

    /**
     * A saved location as the checkout forms use it.
     */
    public function present(CustomerLocation $location): array
    {
        return [
            'id' => $location->id,
            'label' => implode(' · ', array_filter([$location->city, $location->street, $location->short_address])),
            'lat' => $location->lat,
            'lng' => $location->lng,
            'confirmed' => $location->confirmed,
            'short_address' => $location->short_address,
            'building_number' => $location->building_number,
            'additional_number' => $location->additional_number,
            'street' => $location->street,
            'city' => $location->city,
            'state' => $location->state,
            'postcode' => $location->postcode,
        ];
    }
}
