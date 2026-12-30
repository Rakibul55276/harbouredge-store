<?php

namespace App\Push;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

/**
 * Push notifications: phone registration, order and wallet messages, and the admin offer sender.
 */
class PushServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->app->singleton(PushListener::class);

        $this->mergeConfigFrom(__DIR__.'/config/menu.php', 'menu.admin');

        $this->mergeConfigFrom(__DIR__.'/config/acl.php', 'acl');
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/routes.php');

        Event::listen('checkout.order.save.after', [PushListener::class, 'placed']);

        Event::listen('sales.order.update-status.before', [PushListener::class, 'statusChanging']);

        Event::listen('sales.order.update-status.after', [PushListener::class, 'statusChanged']);

        Event::listen('sales.shipment.save.after', [PushListener::class, 'shipped']);

        Event::listen('harbouredge.order.delivered', [PushListener::class, 'delivered']);

        Event::listen('harbouredge.wallet.changed', [PushListener::class, 'walletChanged']);
    }
}
