<?php

namespace App\Providers;

use Barryvdh\Debugbar\Facades\Debugbar;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\ParallelTesting;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\ServiceProvider;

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
            $viewRenderEventManager->addTemplate('harbouredge.payment-icons', ['class' => 'mt-4 justify-center', 'width' => 44]);
        });
    }
}
