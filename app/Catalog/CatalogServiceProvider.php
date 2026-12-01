<?php

namespace App\Catalog;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Webkul\Theme\ViewRenderEventManager;

/**
 * HarbourEdge catalogue tools in the admin: category-based SKU generation on the create-product form.
 */
class CatalogServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/routes.php');

        Event::listen('bagisto.admin.catalog.products.create_form.general.controls.before', function (ViewRenderEventManager $viewRenderEventManager) {
            $viewRenderEventManager->addTemplate('harbouredge.admin.sku-generator');
        });

        Event::listen('catalog.product.create.after', AssignCreateCategory::class);
    }
}
