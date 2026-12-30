<?php

namespace App\Push;

use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Turns store events into notifications on the customer's phones, in each phone's language.
 */
class Notifier
{
    /**
     * Topic every app phone in the language joins for offers.
     */
    public const OFFERS_TOPIC = 'offers_';

    /**
     * Create a new instance.
     */
    public function __construct(
        protected Firebase $firebase,
        protected DeviceTokenRepository $deviceTokenRepository,
    ) {}

    /**
     * Notify every phone the customer is signed in on. Never throws: a failed push must not stop the store.
     */
    public function toCustomer(?int $customerId, string $message, array $params = [], array $data = []): int
    {
        if (! $customerId || ! $this->firebase->configured()) {
            return 0;
        }

        $sent = 0;

        try {
            foreach ($this->deviceTokenRepository->forCustomer($customerId) as $device) {
                $locale = in_array($device->locale, ['en', 'ar'], true) ? $device->locale : 'en';

                $result = $this->firebase->toToken(
                    $device->token,
                    trans('shop::app.harbouredge.push.'.$message.'.title', $params, $locale),
                    trans('shop::app.harbouredge.push.'.$message.'.body', $params, $locale),
                    $data,
                );

                if ($result === Firebase::GONE) {
                    $this->deviceTokenRepository->forget($device->token);
                } elseif ($result === true) {
                    $sent++;
                }
            }
        } catch (Throwable $exception) {
            Log::warning('HarbourEdge push failed', ['error' => $exception->getMessage()]);
        }

        return $sent;
    }

    /**
     * Send an offer to every app phone, in English and Arabic.
     */
    public function offer(PushOffer $offer, ?string $image = null): bool
    {
        $data = ['type' => 'offer', 'product_id' => $offer->product_id, 'category_id' => $offer->category_id];

        $english = $this->firebase->toTopic(self::OFFERS_TOPIC.'en', $offer->title_en, $offer->body_en, $data, $image);

        $arabic = $this->firebase->toTopic(self::OFFERS_TOPIC.'ar', $offer->title_ar, $offer->body_ar, $data, $image);

        return $english || $arabic;
    }
}
