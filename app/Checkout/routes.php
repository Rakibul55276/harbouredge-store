<?php

use App\Checkout\CartSavingsController;
use App\Http\Middleware\RequireStorefrontKey;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'locale', 'theme', 'currency', 'throttle:60,1'])
    ->get('harbouredge/cart/savings', [CartSavingsController::class, 'web'])
    ->name('harbouredge.cart.savings');

Route::middleware([RequireStorefrontKey::class, 'throttle:60,1'])
    ->get('api/harbouredge/cart/savings', [CartSavingsController::class, 'api'])
    ->name('harbouredge.api.cart.savings');
