<?php

use App\Http\Middleware\RequireStorefrontKey;
use App\Otp\OtpController;
use Illuminate\Support\Facades\Route;
use Webkul\Core\Http\Middleware\NoCacheMiddleware;

Route::middleware([RequireStorefrontKey::class])->group(function () {
    Route::get('api/harbouredge/otp/settings', [OtpController::class, 'settings'])
        ->middleware('throttle:60,1,he-otp-settings')
        ->name('harbouredge.api.otp.settings');

    Route::post('api/harbouredge/otp/send', [OtpController::class, 'send'])
        ->middleware('throttle:6,1,he-otp-api')
        ->name('harbouredge.api.otp.send');
});

Route::middleware(['web', 'shop', NoCacheMiddleware::class])->group(function () {
    Route::post('harbouredge/otp/send', [OtpController::class, 'send'])
        ->middleware('throttle:6,1,he-otp-web')
        ->name('shop.harbouredge.otp.send');
});
