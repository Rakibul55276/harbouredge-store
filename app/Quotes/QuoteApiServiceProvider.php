<?php

namespace App\Quotes;

use Illuminate\Support\ServiceProvider;

/**
 * Registers the mobile app's request-a-quote API (built on B2B Suite quotes).
 */
class QuoteApiServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/routes.php');
    }
}
