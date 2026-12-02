<?php

use App\Http\Middleware\RequireStorefrontKey;
use App\Orders\OrderTrackingApiController;
use Illuminate\Support\Facades\Route;

Route::middleware([RequireStorefrontKey::class, 'throttle:60,1'])
    ->get('api/harbouredge/orders/{id}', [OrderTrackingApiController::class, 'show'])
    ->whereNumber('id')
    ->name('harbouredge.api.orders.show');
