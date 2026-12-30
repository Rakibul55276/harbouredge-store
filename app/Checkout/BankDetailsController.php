<?php

namespace App\Checkout;

use Illuminate\Http\JsonResponse;

/**
 * Gives the app the bank account customers pay to when they choose bank transfer.
 */
class BankDetailsController
{
    /**
     * Create a new controller instance.
     */
    public function __construct(protected BankDetails $bankDetails) {}

    /**
     * The bank details entered in the admin; details is null when none are set.
     */
    public function __invoke(): JsonResponse
    {
        $bank = $this->bankDetails->get();

        return response()->json(['data' => array_merge($bank ?? ['details' => null], [
            'title' => trans('shop::app.harbouredge.bank-transfer.title'),
        ])]);
    }
}
