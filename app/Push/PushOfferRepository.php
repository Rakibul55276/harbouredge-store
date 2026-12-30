<?php

namespace App\Push;

use Webkul\Core\Eloquent\Repository;

/**
 * Offers sent to app users.
 */
class PushOfferRepository extends Repository
{
    /**
     * Specify the model class name.
     */
    public function model(): string
    {
        return PushOffer::class;
    }
}
