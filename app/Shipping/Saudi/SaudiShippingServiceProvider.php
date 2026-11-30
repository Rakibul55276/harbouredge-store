<?php

namespace App\Shipping\Saudi;

use App\Shipping\Saudi\Requests\SaudiCartAddressRequest;
use App\Shipping\Saudi\Requests\SaudiCustomerAddressRequest;
use Illuminate\Support\ServiceProvider;
use Webkul\Shop\Http\Requests\CartAddressRequest;
use Webkul\Shop\Http\Requests\Customer\AddressRequest;

/**
 * Saudi-only delivery: region-based carrier, warehouse pickup, Saudi address validation and
 * location detection.
 */
class SaudiShippingServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/config/carriers.php', 'carriers');

        $this->mergeConfigFrom(__DIR__.'/config/system.php', 'core');

        $this->app->bind(CartAddressRequest::class, SaudiCartAddressRequest::class);

        $this->app->bind(AddressRequest::class, SaudiCustomerAddressRequest::class);
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/routes.php');
    }
}
