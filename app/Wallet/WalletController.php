<?php

namespace App\Wallet;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * The customer's wallet page on the website and the wallet endpoint for the app.
 */
class WalletController
{
    /**
     * Create a new controller instance.
     */
    public function __construct(protected Wallet $wallet) {}

    /**
     * The wallet page in the customer's account.
     */
    public function index(): View
    {
        $customerId = auth()->guard('customer')->id();

        return view('harbouredge.storefront.wallet', [
            'balance' => $this->wallet->balance($customerId),
            'transactions' => $this->wallet->history($customerId)->map(fn ($transaction) => $this->wallet->present($transaction)),
        ]);
    }

    /**
     * The signed-in customer's balance and movements, for the app.
     */
    public function show(): JsonResponse
    {
        $customer = Auth::guard('sanctum')->user();

        if (! $customer) {
            return response()->json(['message' => trans('shop::app.harbouredge.wallet.sign-in')], 401);
        }

        $balance = $this->wallet->balance($customer->id);

        return response()->json(['data' => [
            'balance' => $balance,
            'formatted_balance' => core()->formatBasePrice($balance),
            'payment_enabled' => (bool) core()->getConfigData('sales.payment_methods.wallet.active'),
            'transactions' => $this->wallet->history($customer->id)->map(fn ($transaction) => $this->wallet->present($transaction))->values(),
        ]]);
    }
}
