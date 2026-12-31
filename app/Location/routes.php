<?php

use App\Http\Middleware\RequireStorefrontKey;
use App\Location\AddressBookController;
use App\Location\DeliveryLocationController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'locale', 'theme', 'currency', 'throttle:60,1,he-location-web'])->group(function () {
    Route::post('harbouredge/checkout/location', [DeliveryLocationController::class, 'web'])
        ->name('harbouredge.checkout.location');

    Route::get('harbouredge/checkout/saved-locations', [DeliveryLocationController::class, 'savedWeb'])
        ->name('harbouredge.checkout.saved-locations');

    Route::get('api/harbouredge/location/national', [DeliveryLocationController::class, 'national'])
        ->middleware('throttle:20,1,he-national')
        ->name('harbouredge.location.national');
});

Route::middleware([RequireStorefrontKey::class, 'throttle:60,1,he-location-api'])->group(function () {
    Route::post('api/harbouredge/checkout/location', [DeliveryLocationController::class, 'api'])
        ->name('harbouredge.api.checkout.location');

    Route::get('api/harbouredge/saved-locations', [DeliveryLocationController::class, 'savedApi'])
        ->name('harbouredge.api.saved-locations');
});

Route::middleware([RequireStorefrontKey::class, 'throttle:60,1,he-address-book'])->group(function () {
    Route::get('api/harbouredge/addresses', [AddressBookController::class, 'index'])
        ->name('harbouredge.api.addresses.index');

    Route::post('api/harbouredge/addresses', [AddressBookController::class, 'store'])
        ->name('harbouredge.api.addresses.store');

    Route::put('api/harbouredge/addresses/{id}', [AddressBookController::class, 'update'])
        ->whereNumber('id')
        ->name('harbouredge.api.addresses.update');

    Route::post('api/harbouredge/addresses/{id}/default', [AddressBookController::class, 'makeDefault'])
        ->whereNumber('id')
        ->name('harbouredge.api.addresses.default');

    Route::delete('api/harbouredge/addresses/{id}', [AddressBookController::class, 'destroy'])
        ->whereNumber('id')
        ->name('harbouredge.api.addresses.destroy');
});
