<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\Banner;

/**
 * Batch 3.5-B decision 4 - checks banners.* (RolePermissionSeeder's own
 * RESOURCES list), a genuinely new permission resource added by this batch
 * (unlike CouponPolicy's discounts.*, which reused a pre-existing one).
 */
class BannerPolicy
{
    public function viewAny(Admin $actor): bool
    {
        return $actor->can('banners.view');
    }

    public function view(Admin $actor, ?Banner $banner = null): bool
    {
        return $actor->can('banners.view');
    }

    public function create(Admin $actor): bool
    {
        return $actor->can('banners.create');
    }

    public function update(Admin $actor, ?Banner $banner = null): bool
    {
        return $actor->can('banners.update');
    }

    public function delete(Admin $actor, ?Banner $banner = null): bool
    {
        return $actor->can('banners.delete');
    }
}
