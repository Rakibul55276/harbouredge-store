<?php

namespace App\Push;

use Illuminate\Database\Eloquent\Model;

/**
 * An offer the team sent to every app user, kept as a history.
 */
class PushOffer extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'harbouredge_push_offers';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = ['title_en', 'title_ar', 'body_en', 'body_ar', 'product_id', 'category_id', 'admin_id', 'status'];
}
