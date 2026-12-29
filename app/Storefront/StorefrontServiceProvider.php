<?php

namespace App\Storefront;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Webkul\Theme\ViewRenderEventManager;

/**
 * HarbourEdge storefront look: the Material-style theme layer and the mobile bottom navigation, added to
 * every shop page through view render events so the Bagisto theme itself stays untouched; and the home
 * banners endpoint that lets the app show the same Appearance photos.
 */
class StorefrontServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/routes.php');

        Event::listen('bagisto.shop.layout.head.after', function (ViewRenderEventManager $viewRenderEventManager) {
            $viewRenderEventManager->addTemplate('harbouredge.storefront.theme');
        });

        Event::listen('bagisto.shop.layout.body.after', function (ViewRenderEventManager $viewRenderEventManager) {
            $viewRenderEventManager->addTemplate('harbouredge.storefront.bottom-nav');
        });
    }
}
