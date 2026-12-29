<?php

use App\Http\Middleware\RequireStorefrontKey;
use App\Storefront\HomeBannersController;
use Illuminate\Support\Facades\Route;

Route::middleware([RequireStorefrontKey::class, 'throttle:120,1'])->group(function () {
    Route::get('api/harbouredge/home-banners', HomeBannersController::class)->name('harbouredge.api.home-banners');
});
