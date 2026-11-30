<?php

use App\Payment\Moyasar\MoyasarController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'locale', 'theme', 'currency'])->prefix('payment/moyasar')->group(function () {
    Route::get('pay', [MoyasarController::class, 'pay'])->name('moyasar.pay');

    Route::get('callback', [MoyasarController::class, 'callback'])->name('moyasar.callback');
});
