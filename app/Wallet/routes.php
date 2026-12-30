<?php

use App\Http\Middleware\RequireStorefrontKey;
use App\Wallet\WalletAdminController;
use App\Wallet\WalletController;
use Illuminate\Support\Facades\Route;
use Webkul\Core\Http\Middleware\NoCacheMiddleware;
use Webkul\Core\Http\Middleware\PreventRequestsDuringMaintenance;

Route::middleware([RequireStorefrontKey::class, 'throttle:60,1'])
    ->get('api/harbouredge/wallet', [WalletController::class, 'show'])
    ->name('harbouredge.api.wallet');

Route::middleware(['web', 'shop', PreventRequestsDuringMaintenance::class, 'customer', NoCacheMiddleware::class])
    ->get('customer/account/wallet', [WalletController::class, 'index'])
    ->name('shop.customers.account.wallet.index');

Route::middleware(['web', 'shop', NoCacheMiddleware::class])
    ->get('harbouredge/checkout/wallet-status', [WalletController::class, 'checkoutStatus'])
    ->name('shop.harbouredge.checkout.wallet-status');

Route::middleware(['web', 'admin'])->prefix(config('app.admin_url'))->group(function () {
    Route::post('harbouredge/customers/{id}/wallet', [WalletAdminController::class, 'store'])
        ->whereNumber('id')
        ->name('admin.harbouredge.customers.wallet');
});
