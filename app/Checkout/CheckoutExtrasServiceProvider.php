<?php

namespace App\Checkout;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Webkul\Theme\ViewRenderEventManager;

/**
 * Checkout extras for customers: sale savings in the cart, an optional order note, the bank account and
 * wallet balance at the payment step, and turning a guest order into an account.
 */
class CheckoutExtrasServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/config/system.php', 'core');
    }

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

        Event::listen('bagisto.shop.checkout.onepage.payment_methods.after', function (ViewRenderEventManager $viewRenderEventManager) {
            $viewRenderEventManager->addTemplate('harbouredge.engage.order-note-field');

            $viewRenderEventManager->addTemplate('harbouredge.engage.payment-helpers');
        });

        Event::listen('checkout.order.save.after', fn ($order) => app(OrderNotes::class)->attachToOrder($order));

        Event::listen('customer.registration.after', fn ($customer) => app(GuestAccountController::class)->attach($customer));
    }
}
