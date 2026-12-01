<?php

use App\Http\Middleware\RequireStorefrontKey;
use App\Payment\Moyasar\MoyasarApiController;
use App\Payment\Moyasar\MoyasarController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'locale', 'theme', 'currency'])->prefix('payment/moyasar')->group(function () {
    Route::get('pay', [MoyasarController::class, 'pay'])->name('moyasar.pay');

    Route::get('callback', [MoyasarController::class, 'callback'])->name('moyasar.callback');

    Route::get('app-return', [MoyasarApiController::class, 'appReturn'])->name('moyasar.app-return');
});

Route::middleware([RequireStorefrontKey::class, 'throttle:30,1'])->prefix('api/harbouredge/moyasar')->group(function () {
    Route::get('checkout', [MoyasarApiController::class, 'checkout'])->name('moyasar.api.checkout');

    Route::post('confirm', [MoyasarApiController::class, 'confirm'])->name('moyasar.api.confirm');
});
