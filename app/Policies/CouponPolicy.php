<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\Coupon;

/**
 * Batch 3.5-A decision 2 - checks discounts.* (RolePermissionSeeder's own
 * RESOURCES list, since the project's foundation batch), not coupons.* -
 * no new permissions were added for this screen; "coupon" is this
 * project's name for the discounts resource, not a separate one.
 */
class CouponPolicy
{
    public function viewAny(Admin $actor): bool
    {
        return $actor->can('discounts.view');
    }

    public function view(Admin $actor, ?Coupon $coupon = null): bool
    {
        return $actor->can('discounts.view');
    }

    public function create(Admin $actor): bool
    {
        return $actor->can('discounts.create');
    }

    public function update(Admin $actor, ?Coupon $coupon = null): bool
    {
        return $actor->can('discounts.update');
    }

    public function delete(Admin $actor, ?Coupon $coupon = null): bool
    {
        return $actor->can('discounts.delete');
    }
}
