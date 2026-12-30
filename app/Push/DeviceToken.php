<?php

namespace App\Push;

use Illuminate\Database\Eloquent\Model;

/**
 * A phone that can receive push notifications, linked to the customer signed in on it.
 */
class DeviceToken extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'harbouredge_device_tokens';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = ['customer_id', 'token', 'platform', 'locale'];
}
