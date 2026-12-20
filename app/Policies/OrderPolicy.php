<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Order;
use App\Models\User;

/**
 * One policy for admin order screens and customer order history.
 *
 * Laravel discovers OrderPolicy from the Order model name. @can('viewAny', Order::class)
 * calls viewAny(). @can('view', $order) calls view() with that order.
 *
 * Staff access is a Spatie permission. A customer may only see orders whose
 * user_id is theirs. Guest orders have a null user_id, so they stay admin-only.
 */
class OrderPolicy
{
    public function viewAny(User $user): bool
    {
        if ($user->isStaff()) {
            // hasPermissionTo() comes from Spatie's HasRoles trait.
            return $user->hasPermissionTo(Permission::OrdersView);
        }

        // Customers may open the list. The storefront controller then loads
        // only $user->orders(), so they never see someone else's rows.
        return true;
    }

    public function view(User $user, Order $order): bool
    {
        if ($user->isStaff()) {
            return $user->hasPermissionTo(Permission::OrdersView);
        }

        // Ownership check. A guessed order number fails unless user_id matches.
        return $order->user_id === $user->id;
    }

    public function update(User $user, Order $order): bool
    {
        // Customers never change status. Only staff with orders.update may.
        return $user->isStaff() && $user->hasPermissionTo(Permission::OrdersUpdate);
    }
}
