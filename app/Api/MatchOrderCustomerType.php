<?php

namespace App\Api;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Webkul\Customer\Models\Customer;
use Webkul\Customer\Models\CustomerProxy;

/**
 * Lets the API's order list find orders saved under the B2B Suite customer model.
 *
 * B2B Suite replaces Bagisto's customer model, so orders record its class as their customer type, while
 * the API only looks for Bagisto's own class. Without this, signed-in app users see no orders.
 */
class MatchOrderCustomerType implements Scope
{
    /**
     * Apply the scope to a given Eloquent query builder.
     */
    public function apply(Builder $builder, Model $model): void
    {
        $customerType = (new (CustomerProxy::modelClass()))->getMorphClass();

        if ($customerType === Customer::class) {
            return;
        }

        $query = $builder->getQuery();

        foreach ($query->wheres as $index => $where) {
            if (($where['type'] ?? null) !== 'Basic'
                || ! str_ends_with((string) $where['column'], 'customer_type')
                || ($where['value'] ?? null) !== Customer::class) {
                continue;
            }

            unset($query->wheres[$index]);

            $query->wheres = array_values($query->wheres);

            $bindings = $query->bindings['where'];

            array_splice($bindings, array_search(Customer::class, $bindings, true), 1);

            $query->bindings['where'] = $bindings;

            $builder->whereIn($where['column'], [Customer::class, $customerType]);

            return;
        }
    }
}
