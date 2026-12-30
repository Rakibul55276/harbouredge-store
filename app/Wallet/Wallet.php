<?php

namespace App\Wallet;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Webkul\Customer\Repositories\CustomerRepository;

/**
 * Store credit held for a customer, kept as a ledger so every change has a reason and a date.
 *
 * The balance is the sum of the ledger. Spending locks the customer's row first, so two orders
 * placed at the same moment cannot both spend the same credit.
 */
class Wallet
{
    /**
     * Create a new wallet service instance.
     */
    public function __construct(
        protected WalletTransactionRepository $walletTransactionRepository,
        protected CustomerRepository $customerRepository,
    ) {}

    /**
     * The customer's current balance in the base currency.
     */
    public function balance(int $customerId): float
    {
        return round((float) $this->walletTransactionRepository->getModel()
            ->where('customer_id', $customerId)
            ->sum('amount'), 2);
    }

    /**
     * The customer's latest movements, newest first.
     */
    public function history(int $customerId, int $limit = 50): Collection
    {
        return $this->walletTransactionRepository->getModel()
            ->where('customer_id', $customerId)
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    /**
     * Whether the order has already been charged to or refunded from the wallet.
     */
    public function hasMovement(int $orderId, string $type): bool
    {
        return $this->walletTransactionRepository->getModel()
            ->where('order_id', $orderId)
            ->where('type', $type)
            ->exists();
    }

    /**
     * Add credit to the customer's wallet.
     */
    public function credit(int $customerId, float $amount, string $type, ?string $reason = null, ?int $orderId = null, ?int $adminId = null): WalletTransaction
    {
        $transaction = $this->walletTransactionRepository->create([
            'customer_id' => $customerId,
            'amount' => round(abs($amount), 2),
            'type' => $type,
            'reason' => $reason,
            'order_id' => $orderId,
            'admin_id' => $adminId,
        ]);

        Event::dispatch('harbouredge.wallet.changed', $transaction);

        return $transaction;
    }

    /**
     * Take credit from the customer's wallet, refusing to go below zero.
     *
     * @throws InsufficientBalance
     */
    public function debit(int $customerId, float $amount, string $type, ?string $reason = null, ?int $orderId = null, ?int $adminId = null): WalletTransaction
    {
        $amount = round(abs($amount), 2);

        $transaction = DB::transaction(function () use ($customerId, $amount, $type, $reason, $orderId, $adminId) {
            $this->customerRepository->getModel()->whereKey($customerId)->lockForUpdate()->first();

            if ($this->balance($customerId) + 0.001 < $amount) {
                throw new InsufficientBalance(trans('shop::app.harbouredge.wallet.insufficient'));
            }

            return $this->walletTransactionRepository->create([
                'customer_id' => $customerId,
                'amount' => -$amount,
                'type' => $type,
                'reason' => $reason,
                'order_id' => $orderId,
                'admin_id' => $adminId,
            ]);
        });

        Event::dispatch('harbouredge.wallet.changed', $transaction);

        return $transaction;
    }

    /**
     * A movement shaped for the website, the app and the admin panel.
     *
     * @return array<string, mixed>
     */
    public function present(WalletTransaction $transaction): array
    {
        return [
            'id' => $transaction->id,
            'amount' => $transaction->amount,
            'formatted_amount' => ($transaction->amount >= 0 ? '+' : '−').core()->formatBasePrice(abs($transaction->amount)),
            'type' => $transaction->type,
            'label' => trans('shop::app.harbouredge.wallet.types.'.$transaction->type),
            'reason' => $transaction->reason,
            'order_id' => $transaction->order_id,
            'created_at' => $transaction->created_at?->toIso8601String(),
            'date' => $transaction->created_at ? core()->formatDate($transaction->created_at, 'd M Y') : null,
        ];
    }
}
