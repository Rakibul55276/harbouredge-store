<?php

namespace App\Wallet;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Webkul\Customer\Repositories\CustomerRepository;

/**
 * Lets an admin add or take away a customer's store credit from the customer page.
 */
class WalletAdminController
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        protected Wallet $wallet,
        protected CustomerRepository $customerRepository,
    ) {}

    /**
     * Record an admin credit or deduction.
     */
    public function store(Request $request, int $id): RedirectResponse
    {
        abort_unless(bouncer()->hasPermission('customers.customers.edit'), 401);

        $customer = $this->customerRepository->findOrFail($id);

        $data = $request->validate([
            'action' => 'required|in:add,deduct',
            'amount' => 'required|numeric|min:0.01|max:100000',
            'reason' => 'required|string|max:190',
        ]);

        $adminId = auth()->guard('admin')->id();

        if ($data['action'] === 'add') {
            $this->wallet->credit($customer->id, (float) $data['amount'], WalletTransaction::CREDIT, $data['reason'], null, $adminId);
        } else {
            try {
                $this->wallet->debit($customer->id, (float) $data['amount'], WalletTransaction::DEBIT, $data['reason'], null, $adminId);
            } catch (InsufficientBalance) {
                session()->flash('error', trans('admin::app.harbouredge.wallet.too-much'));

                return redirect()->back();
            }
        }

        session()->flash('success', trans('admin::app.harbouredge.wallet.saved', [
            'balance' => core()->formatBasePrice($this->wallet->balance($customer->id)),
        ]));

        return redirect()->back();
    }
}
