<?php

use App\Http\Middleware\RequireStorefrontKey;
use App\Orders\FulfilmentController;
use App\Orders\OrderTrackingApiController;
use Illuminate\Support\Facades\Route;

Route::middleware([RequireStorefrontKey::class, 'throttle:60,1'])
    ->get('api/harbouredge/orders/{id}', [OrderTrackingApiController::class, 'show'])
    ->whereNumber('id')
    ->name('harbouredge.api.orders.show');

Route::middleware(['web', 'admin'])->prefix(config('app.admin_url'))->group(function () {
    Route::post('harbouredge/orders/{id}/delivered', [FulfilmentController::class, 'deliver'])
        ->whereNumber('id')
        ->name('admin.harbouredge.orders.delivered');
});
