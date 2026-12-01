<?php

namespace App\Api;

use Webkul\BagistoApi\Models\StorefrontKey;
use Webkul\Core\Eloquent\Repository;

/**
 * Storefront API keys (the X-STOREFRONT-KEY header the mobile app sends).
 */
class StorefrontKeyRepository extends Repository
{
    /**
     * Specify the model class name.
     */
    public function model(): string
    {
        return StorefrontKey::class;
    }
}
