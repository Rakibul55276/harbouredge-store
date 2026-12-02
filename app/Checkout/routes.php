<?php

use App\Checkout\BankDetailsController;
use App\Checkout\CartSavingsController;
use App\Checkout\GuestAccountController;
use App\Checkout\OrderNotesController;
use App\Http\Middleware\RequireStorefrontKey;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'locale', 'theme', 'currency', 'throttle:60,1'])->group(function () {
    Route::get('harbouredge/cart/savings', [CartSavingsController::class, 'web'])->name('harbouredge.cart.savings');

    Route::post('harbouredge/checkout/note', [OrderNotesController::class, 'web'])->name('harbouredge.checkout.note');

    Route::get('harbouredge/guest-account', [GuestAccountController::class, 'start'])->name('harbouredge.guest-account');
});

Route::middleware([RequireStorefrontKey::class, 'throttle:60,1'])->group(function () {
    Route::get('api/harbouredge/cart/savings', [CartSavingsController::class, 'api'])->name('harbouredge.api.cart.savings');

    Route::post('api/harbouredge/checkout/note', [OrderNotesController::class, 'api'])->name('harbouredge.api.checkout.note');

    Route::get('api/harbouredge/bank-details', BankDetailsController::class)->name('harbouredge.api.bank-details');
});
