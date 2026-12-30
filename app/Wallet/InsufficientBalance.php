<?php

namespace App\Wallet;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * Thrown when a customer's store credit does not cover the amount being spent.
 *
 * It renders as a plain message, so a customer whose balance is too low is told so at checkout,
 * on the website and in the app, instead of seeing an error page.
 */
class InsufficientBalance extends RuntimeException
{
    /**
     * Render the exception as a message for the customer.
     */
    public function render(Request $request): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json(['message' => $this->getMessage()], 422);
        }

        session()->flash('error', $this->getMessage());

        return redirect()->back();
    }
}
