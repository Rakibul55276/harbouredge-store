<?php

namespace App\Suggestions;

use Illuminate\Database\Eloquent\Model;

/**
 * One product a shopper looked at or one search they made, used to suggest products to them.
 */
class Browsing extends Model
{
    /**
     * A product page was opened.
     */
    public const VIEW = 'view';

    /**
     * A search was made.
     */
    public const SEARCH = 'search';

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'harbouredge_browsing';

    /**
     * Only the time the row was written is kept.
     */
    public const UPDATED_AT = null;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = ['customer_id', 'visitor_id', 'kind', 'product_id', 'term'];
}
