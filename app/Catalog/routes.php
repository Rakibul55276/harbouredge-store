<?php

use App\Catalog\ProductExtrasController;
use App\Catalog\SkuController;
use App\Http\Middleware\RequireStorefrontKey;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'admin'])->prefix(config('app.admin_url'))->group(function () {
    Route::get('harbouredge/sku/next', [SkuController::class, 'next'])->name('admin.harbouredge.sku.next');
});

Route::middleware([RequireStorefrontKey::class, 'throttle:120,1'])->group(function () {
    Route::get('api/harbouredge/products/extras', ProductExtrasController::class)->name('harbouredge.api.products.extras');
});
