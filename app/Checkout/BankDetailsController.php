<?php

namespace App\Checkout;

use Illuminate\Http\JsonResponse;

/**
 * Gives the app the bank details customers pay to when they choose bank transfer.
 */
class BankDetailsController
{
    /**
     * The bank details entered in the admin, or null when none are set.
     */
    public function __invoke(): JsonResponse
    {
        $details = trim((string) core()->getConfigData('sales.payment_methods.moneytransfer.mailing_address'));

        return response()->json(['data' => [
            'details' => $details !== '' ? $details : null,
            'title' => trans('shop::app.harbouredge.bank-transfer.title'),
        ]]);
    }
}
