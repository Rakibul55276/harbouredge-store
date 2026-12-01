<?php

use App\Http\Middleware\RequireStorefrontKey;
use App\Quotes\QuoteApiController;
use Illuminate\Support\Facades\Route;

Route::middleware([RequireStorefrontKey::class, 'throttle:30,1'])->prefix('api/harbouredge/quotes')->group(function () {
    Route::get('/', [QuoteApiController::class, 'index'])->name('harbouredge.api.quotes.index');

    Route::post('/', [QuoteApiController::class, 'store'])->name('harbouredge.api.quotes.store');
});
