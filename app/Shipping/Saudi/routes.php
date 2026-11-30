<?php

use App\Shipping\Saudi\LocationController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'locale', 'theme', 'currency', 'throttle:60,1'])->prefix('api/harbouredge/location')->group(function () {
    Route::get('reverse', [LocationController::class, 'reverse'])->name('harbouredge.location.reverse');

    Route::get('quotes', [LocationController::class, 'quotes'])->name('harbouredge.location.quotes');
});
