<?php

use App\Catalog\SkuController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'admin'])->prefix(config('app.admin_url'))->group(function () {
    Route::get('harbouredge/sku/next', [SkuController::class, 'next'])->name('admin.harbouredge.sku.next');
});
