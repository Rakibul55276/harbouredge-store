<?php

namespace App\Http\Middleware;

use Webkul\BagistoApi\Http\Middleware\VerifyStorefrontKey;
use Webkul\BagistoApi\Services\ApiKeyService;

/**
 * Requires the X-STOREFRONT-KEY header on HarbourEdge's own API routes (/api/harbouredge/...).
 *
 * The package's middleware only checks paths under /api/shop, so this applies the same key
 * validation, rate limit and logging to every route it is attached to.
 */
class RequireStorefrontKey extends VerifyStorefrontKey
{
    /**
     * Every route using this middleware needs a shop key.
     */
    protected function getRequiredKeyType(string $path): ?string
    {
        return ApiKeyService::KEY_TYPE_SHOP;
    }
}
