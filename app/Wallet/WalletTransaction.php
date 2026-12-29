<?php

namespace App\Wallet;

use Illuminate\Database\Eloquent\Model;

/**
 * One movement of a customer's store credit: positive adds credit, negative spends it.
 */
class WalletTransaction extends Model
{
    /**
     * Credit added by an admin.
     */
    public const CREDIT = 'credit';

    /**
     * Credit removed by an admin.
     */
    public const DEBIT = 'debit';

    /**
     * Credit spent on an order.
     */
    public const ORDER = 'order';

    /**
     * Credit returned by a refund.
     */
    public const REFUND = 'refund';

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'harbouredge_wallet_transactions';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = ['customer_id', 'amount', 'type', 'reason', 'order_id', 'admin_id'];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = ['amount' => 'float'];
}
