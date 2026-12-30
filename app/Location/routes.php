<?php

use App\Http\Middleware\RequireStorefrontKey;
use App\Location\DeliveryLocationController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'locale', 'theme', 'currency', 'throttle:60,1,he-location-web'])
    ->post('harbouredge/checkout/location', [DeliveryLocationController::class, 'web'])
    ->name('harbouredge.checkout.location');

Route::middleware([RequireStorefrontKey::class, 'throttle:60,1,he-location-api'])
    ->post('api/harbouredge/checkout/location', [DeliveryLocationController::class, 'api'])
    ->name('harbouredge.api.checkout.location');
