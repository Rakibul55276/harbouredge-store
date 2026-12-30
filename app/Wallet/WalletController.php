<?php

namespace App\Wallet;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Webkul\Checkout\Facades\Cart;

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

    /**
     * Whether the signed-in customer's wallet covers the cart, for the checkout page.
     */
    public function checkoutStatus(): JsonResponse
    {
        $customerId = auth()->guard('customer')->id();

        $total = (float) (Cart::getCart()?->base_grand_total ?? 0);

        $balance = $customerId ? $this->wallet->balance($customerId) : 0;

        return response()->json(['data' => [
            'signed_in' => (bool) $customerId,
            'balance' => $balance,
            'total' => $total,
            'enough' => $customerId && $total > 0 && $balance + 0.001 >= $total,
        ]]);
    }
}
