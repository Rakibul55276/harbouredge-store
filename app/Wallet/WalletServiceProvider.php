<?php

namespace App\Wallet;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Webkul\Theme\ViewRenderEventManager;

/**
 * Store credit: the wallet payment method, its routes, the admin card and the account page.
 */
class WalletServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/config/payment-methods.php', 'payment_methods');

        $this->mergeConfigFrom(__DIR__.'/config/system.php', 'core');

        $this->mergeConfigFrom(__DIR__.'/config/menu.php', 'menu.customer');
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/routes.php');

        Event::listen('checkout.order.save.after', [WalletOrderListener::class, 'placed']);

        Event::listen('sales.refund.save.after', [WalletOrderListener::class, 'refunded']);

        Event::listen('bagisto.admin.customers.customers.view.card.accordion.customer.before', function (ViewRenderEventManager $viewRenderEventManager) {
            $viewRenderEventManager->addTemplate('harbouredge.admin.wallet');
        });
    }
}
