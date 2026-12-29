<?php

namespace App\Wallet;

use Webkul\Core\Eloquent\Repository;

/**
 * Customers' store credit movements.
 */
class WalletTransactionRepository extends Repository
{
    /**
     * Specify the model class name.
     */
    public function model(): string
    {
        return WalletTransaction::class;
    }
}
