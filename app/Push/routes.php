<?php

use App\Http\Middleware\RequireStorefrontKey;
use App\Push\DeviceController;
use App\Push\OfferAdminController;
use Illuminate\Support\Facades\Route;

Route::middleware([RequireStorefrontKey::class, 'throttle:30,1,he-devices'])->group(function () {
    Route::post('api/harbouredge/devices', [DeviceController::class, 'store'])
        ->name('harbouredge.api.devices.store');

    Route::post('api/harbouredge/devices/remove', [DeviceController::class, 'destroy'])
        ->name('harbouredge.api.devices.destroy');
});

Route::middleware(['web', 'admin'])->prefix(config('app.admin_url'))->group(function () {
    Route::get('harbouredge/offers', [OfferAdminController::class, 'index'])
        ->name('admin.harbouredge.offers.index');

    Route::post('harbouredge/offers', [OfferAdminController::class, 'store'])
        ->middleware('throttle:10,1,he-offers')
        ->name('admin.harbouredge.offers.store');
});
