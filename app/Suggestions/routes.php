<?php

use App\Http\Middleware\RequireStorefrontKey;
use App\Suggestions\SuggestionController;
use Illuminate\Support\Facades\Route;
use Webkul\Core\Http\Middleware\NoCacheMiddleware;

Route::middleware([RequireStorefrontKey::class, 'throttle:120,1,he-suggest-api'])->group(function () {
    Route::get('api/harbouredge/suggestions', [SuggestionController::class, 'api'])
        ->name('harbouredge.api.suggestions');

    Route::post('api/harbouredge/activity', [SuggestionController::class, 'recordApi'])
        ->name('harbouredge.api.activity');
});

Route::middleware(['web', 'shop', NoCacheMiddleware::class, 'throttle:120,1,he-suggest-web'])->group(function () {
    Route::get('harbouredge/suggestions', [SuggestionController::class, 'web'])
        ->name('shop.harbouredge.suggestions');

    Route::post('harbouredge/activity', [SuggestionController::class, 'recordWeb'])
        ->name('shop.harbouredge.activity');
});
