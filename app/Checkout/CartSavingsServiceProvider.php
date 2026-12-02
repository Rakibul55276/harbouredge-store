<?php

namespace App\Checkout;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Webkul\Theme\ViewRenderEventManager;

/**
 * Shows customers what they save on sale-priced items, in the cart and to the app.
 */
class CartSavingsServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/routes.php');

        Event::listen('bagisto.shop.checkout.cart.item_details.after', function (ViewRenderEventManager $viewRenderEventManager) {
            $viewRenderEventManager->addTemplate('harbouredge.engage.item-saving');
        });

        Event::listen('bagisto.shop.checkout.cart.summary.grand_total.after', function (ViewRenderEventManager $viewRenderEventManager) {
            $viewRenderEventManager->addTemplate('harbouredge.engage.cart-saving');
        });
    }
}
