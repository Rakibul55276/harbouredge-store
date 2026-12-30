<?php

namespace App\Otp;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Webkul\Theme\ViewRenderEventManager;

/**
 * Mobile number and one-time code at registration, on the website and in the app.
 */
class OtpServiceProvider extends ServiceProvider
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

        Event::listen('customer.registration.before', [RegistrationGate::class, 'check']);

        Event::listen('customer.registration.after', [RegistrationGate::class, 'saved']);

        Event::listen('bagisto.shop.customers.signup_form_controls.before', function (ViewRenderEventManager $viewRenderEventManager) {
            $viewRenderEventManager->addTemplate('harbouredge.engage.signup-otp');
        });
    }
}
