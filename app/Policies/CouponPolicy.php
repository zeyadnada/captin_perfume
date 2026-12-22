<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Coupon;
use App\Models\User;

class CouponPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(Permission::CouponsView);
    }

    public function view(User $user, Coupon $coupon): bool
    {
        return $user->hasPermissionTo(Permission::CouponsView);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo(Permission::CouponsCreate);
    }

    public function update(User $user, Coupon $coupon): bool
    {
        return $user->hasPermissionTo(Permission::CouponsUpdate);
    }

    public function delete(User $user, Coupon $coupon): bool
    {
        return $user->hasPermissionTo(Permission::CouponsDelete);
    }
}
