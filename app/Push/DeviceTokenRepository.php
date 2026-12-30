<?php

namespace App\Push;

use Illuminate\Support\Collection;
use Webkul\Core\Eloquent\Repository;

/**
 * Phones registered for push notifications.
 */
class DeviceTokenRepository extends Repository
{
    /**
     * Specify the model class name.
     */
    public function model(): string
    {
        return DeviceToken::class;
    }

    /**
     * Save the phone's token, moving it to whoever is signed in on it now.
     */
    public function register(string $token, ?int $customerId, string $platform, string $locale): DeviceToken
    {
        return $this->getModel()->updateOrCreate(
            ['token' => $token],
            ['customer_id' => $customerId, 'platform' => $platform, 'locale' => $locale],
        );
    }

    /**
     * Forget a phone, after sign-out or when Firebase says the token is no longer valid.
     */
    public function forget(string $token): void
    {
        $this->getModel()->where('token', $token)->delete();
    }

    /**
     * The phones the customer is signed in on.
     */
    public function forCustomer(int $customerId): Collection
    {
        return $this->getModel()->where('customer_id', $customerId)->get();
    }
}
