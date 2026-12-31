<?php

namespace App\Location;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Webkul\Checkout\Facades\Cart;
use Webkul\Theme\ViewRenderEventManager;

/**
 * The delivery spot confirmed on the map at checkout, saved with the order and shown to the team.
 */
class LocationServiceProvider extends ServiceProvider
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

        Event::listen('checkout.order.save.after', fn ($order) => app(DeliveryLocations::class)->attachToOrder($order));

        Event::listen(['customer.addresses.create.after', 'customer.addresses.update.after'], function ($address) {
            if (! request()->hasAny(['he_label', 'he_label_name']) || ! $address) {
                return;
            }

            $cartId = Cart::getCart()?->id;

            app(AddressBook::class)->tag(
                $address,
                request()->input('he_label'),
                request()->input('he_label_name'),
                $cartId ? app(DeliveryLocations::class)->forCart($cartId) : [],
            );
        });

        Event::listen('bagisto.admin.sales.order.left_component.before', function (ViewRenderEventManager $viewRenderEventManager) {
            $viewRenderEventManager->addTemplate('harbouredge.admin.delivery-location');
        });
    }
}
