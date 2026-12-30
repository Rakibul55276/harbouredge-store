<?php

namespace App\Location;

use Illuminate\Database\Eloquent\Model;

/**
 * A delivery spot and National Address a signed-in customer used before, offered again at checkout.
 */
class CustomerLocation extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'harbouredge_customer_locations';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'customer_id', 'lat', 'lng', 'confirmed', 'short_address', 'building_number', 'additional_number',
        'street', 'city', 'state', 'postcode', 'last_used_at',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'lat' => 'float',
        'lng' => 'float',
        'confirmed' => 'boolean',
        'last_used_at' => 'datetime',
    ];
}
