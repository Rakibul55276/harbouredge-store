<?php

namespace App\Location;

use App\Shipping\Saudi\SaudiAddressRules;
use App\Shipping\Saudi\SaudiRegions;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Webkul\Customer\Contracts\CustomerAddress;
use Webkul\Customer\Repositories\CustomerAddressRepository;

/**
 * A customer's saved delivery addresses: Bagisto's address book, with a label (home, office or a name of
 * the customer's own), the confirmed map spot and the Saudi National Address kept in each address's
 * "additional" data, so checkout only needs a tap on one of them.
 */
class AddressBook
{
    /**
     * The labels a customer can give an address.
     */
    public const LABELS = ['home', 'office', 'other'];

    /**
     * Where the extra details live inside an address's "additional" data.
     */
    public const KEY = 'harbouredge';

    /**
     * How many addresses one customer can keep.
     */
    public const LIMIT = 20;

    /**
     * Create a new instance.
     */
    public function __construct(protected CustomerAddressRepository $customerAddressRepository) {}

    /**
     * Rules for an address sent by the app.
     *
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return [
            'label' => ['nullable', Rule::in(self::LABELS)],
            'label_name' => ['nullable', 'string', 'max:40'],
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:191'],
            'company_name' => ['nullable', 'string', 'max:191'],
            'street' => ['required', 'string', 'max:500'],
            'state' => ['required', Rule::in(SaudiRegions::codes())],
            'city' => ['required', 'string', 'max:100'],
            'postcode' => ['required', 'digits:5'],
            'phone' => ['required', 'regex:'.SaudiAddressRules::PHONE_PATTERN],
            'default' => ['nullable', 'boolean'],
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
            'accuracy' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'confirmed' => ['nullable', 'boolean'],
            'short_address' => ['nullable', 'string', 'max:20'],
            'building_number' => ['nullable', 'string', 'max:10'],
            'additional_number' => ['nullable', 'string', 'max:10'],
        ];
    }

    /**
     * The customer's addresses, the default one first, then the newest.
     */
    public function forCustomer(int $customerId): Collection
    {
        return $this->customerAddressRepository->getModel()
            ->where('customer_id', $customerId)
            ->where('address_type', 'customer')
            ->orderByDesc('default_address')
            ->orderByDesc('id')
            ->limit(self::LIMIT)
            ->get();
    }

    /**
     * One of the customer's addresses, or null when it is not theirs.
     */
    public function find(int $customerId, int $id): ?CustomerAddress
    {
        return $this->customerAddressRepository->getModel()
            ->where('customer_id', $customerId)
            ->where('address_type', 'customer')
            ->find($id);
    }

    /**
     * Whether the customer has room for one more address.
     */
    public function hasRoom(int $customerId): bool
    {
        return $this->customerAddressRepository->getModel()
            ->where('customer_id', $customerId)
            ->where('address_type', 'customer')
            ->count() < self::LIMIT;
    }

    /**
     * Create an address, or update it when one is given, from validated app data.
     */
    public function save(int $customerId, array $data, ?CustomerAddress $address = null): CustomerAddress
    {
        $first = ! $address && ! $this->forCustomer($customerId)->count();

        $default = ! empty($data['default']) || $first;

        if ($default) {
            $this->clearDefault($customerId);
        }

        $attributes = [
            'customer_id' => $customerId,
            'first_name' => trim($data['first_name']),
            'last_name' => trim($data['last_name']),
            'email' => trim($data['email']),
            'company_name' => trim((string) ($data['company_name'] ?? '')) ?: null,
            'address' => trim($data['street']),
            'country' => 'SA',
            'state' => $data['state'],
            'city' => trim($data['city']),
            'postcode' => $data['postcode'],
            'phone' => SaudiAddressRules::normalisePhone($data['phone']),
            'default_address' => $default ? 1 : ($address?->default_address ? 1 : 0),
            'additional' => $this->mergeDetails($address, $this->detailsFrom($data)),
        ];

        return $address
            ? $this->customerAddressRepository->update($attributes, $address->id)
            : $this->customerAddressRepository->create($attributes);
    }

    /**
     * Make an address the customer's default.
     */
    public function makeDefault(CustomerAddress $address): CustomerAddress
    {
        $this->clearDefault($address->customer_id);

        return $this->customerAddressRepository->update(['default_address' => 1], $address->id);
    }

    /**
     * Delete an address; when it was the default, the newest one left becomes the default.
     */
    public function delete(CustomerAddress $address): void
    {
        $wasDefault = (bool) $address->default_address;

        $customerId = $address->customer_id;

        $this->customerAddressRepository->delete($address->id);

        if ($wasDefault && ($next = $this->forCustomer($customerId)->first())) {
            $this->makeDefault($next);
        }
    }

    /**
     * Label an address saved from the website's checkout, with the spot and National Address the
     * cart holds.
     */
    public function tag(CustomerAddress $address, ?string $label, ?string $labelName, array $cartLocation): void
    {
        $details = array_filter([
            'label' => in_array($label, self::LABELS, true) ? $label : null,
            'label_name' => $labelName !== null ? (mb_substr(trim($labelName), 0, 40) ?: null) : null,
        ], fn ($value) => $value !== null);

        if (isset($cartLocation['lat'], $cartLocation['lng'])) {
            $details += [
                'lat' => (float) $cartLocation['lat'],
                'lng' => (float) $cartLocation['lng'],
                'accuracy' => $cartLocation['accuracy'] ?? null,
                'confirmed' => (bool) ($cartLocation['confirmed'] ?? false),
            ];
        }

        $details += array_filter(NationalAddress::clean($cartLocation['national'] ?? []));

        if ($details === []) {
            return;
        }

        $additional = $this->mergeDetails($address, $details);

        $this->customerAddressRepository->update(['additional' => $additional], $address->id);

        $address->additional = $additional;
    }

    /**
     * The label, spot and National Address kept with an address.
     *
     * @return array<string, mixed>
     */
    public function details(CustomerAddress $address): array
    {
        $additional = $address->additional;

        if (is_string($additional)) {
            $additional = json_decode($additional, true);
        }

        $details = is_array($additional) ? ($additional[self::KEY] ?? []) : [];

        return is_array($details) ? $details : [];
    }

    /**
     * An address as the app shows it.
     *
     * @return array<string, mixed>
     */
    public function present(CustomerAddress $address): array
    {
        $details = $this->details($address);

        return [
            'id' => $address->id,
            'label' => $details['label'] ?? 'other',
            'label_name' => $details['label_name'] ?? null,
            'first_name' => $address->first_name,
            'last_name' => $address->last_name,
            'email' => $address->email,
            'company_name' => $address->company_name,
            'street' => str_replace(PHP_EOL, ', ', (string) $address->address),
            'state' => $address->state,
            'city' => $address->city,
            'postcode' => $address->postcode,
            'phone' => $address->phone,
            'default' => (bool) $address->default_address,
            'lat' => $details['lat'] ?? null,
            'lng' => $details['lng'] ?? null,
            'accuracy' => $details['accuracy'] ?? null,
            'confirmed' => (bool) ($details['confirmed'] ?? false),
            'short_address' => $details['short_address'] ?? null,
            'building_number' => $details['building_number'] ?? null,
            'additional_number' => $details['additional_number'] ?? null,
        ];
    }

    /**
     * The extra details found in validated app data.
     *
     * @return array<string, mixed>
     */
    protected function detailsFrom(array $data): array
    {
        $hasSpot = isset($data['lat'], $data['lng']);

        return array_merge([
            'label' => $data['label'] ?? 'other',
            'label_name' => trim((string) ($data['label_name'] ?? '')) ?: null,
            'lat' => $hasSpot ? round((float) $data['lat'], 7) : null,
            'lng' => $hasSpot ? round((float) $data['lng'], 7) : null,
            'accuracy' => $hasSpot && isset($data['accuracy']) ? (int) $data['accuracy'] : null,
            'confirmed' => $hasSpot && ! empty($data['confirmed']),
        ], NationalAddress::clean($data));
    }

    /**
     * The address's "additional" data with new details merged in, as stored.
     */
    protected function mergeDetails(?CustomerAddress $address, array $details): string
    {
        $additional = $address?->additional;

        if (is_string($additional)) {
            $additional = json_decode($additional, true);
        }

        $additional = is_array($additional) ? $additional : [];

        $additional[self::KEY] = array_merge($address ? $this->details($address) : [], $details);

        return json_encode($additional, JSON_UNESCAPED_UNICODE);
    }

    /**
     * Take the default mark off all of a customer's addresses.
     */
    protected function clearDefault(int $customerId): void
    {
        $this->customerAddressRepository->getModel()
            ->where('customer_id', $customerId)
            ->where('address_type', 'customer')
            ->where('default_address', 1)
            ->update(['default_address' => 0]);
    }
}
