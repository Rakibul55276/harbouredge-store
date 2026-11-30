<?php

namespace App\Payment\Moyasar;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

/**
 * Registers the Moyasar payment method, its admin settings, routes and refund listener.
 */
class MoyasarServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/config/payment-methods.php', 'payment_methods');

        $this->mergeConfigFrom(__DIR__.'/config/system.php', 'core');
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/routes.php');

        Event::listen('sales.refund.save.after', [RefundListener::class, 'handle']);
    }
}
