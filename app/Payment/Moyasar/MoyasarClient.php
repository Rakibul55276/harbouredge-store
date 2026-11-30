<?php

namespace App\Payment\Moyasar;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

/**
 * Minimal server-side client for Moyasar's REST API (secret key, HTTP basic auth).
 */
class MoyasarClient
{
    /**
     * Moyasar API base URL.
     */
    public const BASE_URL = 'https://api.moyasar.com/v1';

    /**
     * Fetch a payment by its id.
     *
     * @return array<string, mixed>
     */
    public function fetchPayment(string $paymentId): array
    {
        return $this->request()
            ->get(self::BASE_URL.'/payments/'.rawurlencode($paymentId))
            ->throw()
            ->json();
    }

    /**
     * Refund a payment, fully or partially. The amount is in halalas.
     *
     * @return array<string, mixed>
     */
    public function refund(string $paymentId, ?int $amount = null): array
    {
        return $this->request()
            ->post(self::BASE_URL.'/payments/'.rawurlencode($paymentId).'/refund', array_filter(['amount' => $amount]))
            ->throw()
            ->json();
    }

    /**
     * Authenticated request using the secret key from the admin settings.
     */
    protected function request(): PendingRequest
    {
        return Http::withBasicAuth((string) core()->getConfigData('sales.payment_methods.moyasar.secret_key'), '')
            ->acceptJson()
            ->timeout(20);
    }
}
