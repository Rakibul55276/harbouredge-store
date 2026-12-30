<?php

namespace App\Suggestions;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Webkul\Theme\ViewRenderEventManager;

/**
 * "Suggested for you": the home page row and the views and searches it learns from.
 */
class SuggestionServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/routes.php');

        Event::listen('bagisto.shop.layout.content.before', function (ViewRenderEventManager $viewRenderEventManager) {
            if (request()->routeIs('shop.home.index')) {
                $viewRenderEventManager->addTemplate('harbouredge.engage.suggestions');
            }
        });

        Event::listen('bagisto.shop.products.view.after', function (ViewRenderEventManager $viewRenderEventManager) {
            $viewRenderEventManager->addTemplate('harbouredge.engage.view-marker');
        });

        Event::listen('bagisto.shop.layout.body.after', function (ViewRenderEventManager $viewRenderEventManager) {
            $viewRenderEventManager->addTemplate('harbouredge.engage.activity');
        });
    }
}
