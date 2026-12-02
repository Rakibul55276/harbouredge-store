<?php

namespace App\Providers;

use App\Api\MatchOrderCustomerType;
use Barryvdh\Debugbar\Facades\Debugbar;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\ParallelTesting;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\ServiceProvider;
use Webkul\BagistoApi\Models\CustomerOrder;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $allowedIPs = array_map('trim', explode(',', config('app.debug_allowed_ips', '')));

        $allowedIPs = array_filter($allowedIPs);

        if (empty($allowedIPs)) {
            return;
        }

        if (in_array(Request::ip(), $allowedIPs)) {
            Debugbar::enable();
        } else {
            Debugbar::disable();
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        CustomerOrder::addGlobalScope(new MatchOrderCustomerType);

        ParallelTesting::setUpTestDatabase(function (string $database, int $token) {
            Artisan::call('db:seed');
        });

        Event::listen('bagisto.shop.products.view.buy_now.after', function ($viewRenderEventManager) {
            $viewRenderEventManager->addTemplate('harbouredge.request-quote');
        });

        Event::listen('bagisto.shop.layout.footer.footer_text.after', function ($viewRenderEventManager) {
            $viewRenderEventManager->addTemplate('harbouredge.payment-icons', ['class' => 'max-md:hidden', 'width' => 40]);
        });

        Event::listen('bagisto.shop.checkout.cart.summary.proceed_to_checkout.after', function ($viewRenderEventManager) {
            $viewRenderEventManager->addTemplate('harbouredge.cart-extras');
        });

        Event::listen('bagisto.shop.layout.content.after', function ($viewRenderEventManager) {
            $viewRenderEventManager->addTemplate('harbouredge.engage.bank-details-success');
        });

        Event::listen('bagisto.shop.customers.account.orders.view.before', function ($viewRenderEventManager) {
            $viewRenderEventManager->addTemplate('harbouredge.engage.bank-details');
        });

        Event::listen('bagisto.shop.layout.body.after', function ($viewRenderEventManager) {
            $viewRenderEventManager->addTemplate('harbouredge.engage.whatsapp-button');
        });

        Event::listen('bagisto.shop.checkout.cart.item.listing.before', function ($viewRenderEventManager) {
            $viewRenderEventManager->addTemplate('harbouredge.engage.free-delivery-bar', ['class' => 'mb-5 block']);
        });

        Event::listen('bagisto.shop.checkout.mini-cart.drawer.content.before', function ($viewRenderEventManager) {
            $viewRenderEventManager->addTemplate('harbouredge.engage.free-delivery-bar', ['class' => 'mb-4 block']);
        });

        Event::listen('bagisto.shop.products.price.after', function ($viewRenderEventManager) {
            $viewRenderEventManager->addTemplate('harbouredge.engage.stock-note');
        });

        Event::listen('bagisto.shop.products.view.after', function ($viewRenderEventManager) {
            $viewRenderEventManager->addTemplate('harbouredge.engage.recently-viewed');
        });
    }
}
