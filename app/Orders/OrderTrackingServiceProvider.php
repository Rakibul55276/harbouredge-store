<?php

namespace App\Orders;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Webkul\Theme\ViewRenderEventManager;

/**
 * Order status, history and tracking for customers, on the website order page and in the app; and the
 * fulfilment panel on the admin order page (next step, Mark as delivered, WhatsApp updates).
 */
class OrderTrackingServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/routes.php');

        Event::listen('bagisto.shop.customers.account.orders.view.before', function (ViewRenderEventManager $viewRenderEventManager) {
            $viewRenderEventManager->addTemplate('harbouredge.engage.order-tracking');
        });

        Event::listen('bagisto.admin.sales.order.left_component.before', function (ViewRenderEventManager $viewRenderEventManager) {
            $viewRenderEventManager->addTemplate('harbouredge.admin.fulfilment');
        });
    }
}
