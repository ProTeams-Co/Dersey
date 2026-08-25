<?php

namespace App\Observers;

use App\Exceptions\CouponHasUsagesException;
use App\Models\Coupon;

/**
 * Batch 3.5-A decision 3 - delegates to Coupon::canBeDeleted() so the
 * admin UI's disabled-delete-button check and this hard enforcement check
 * the exact same thing, same pattern as CategoryObserver/
 * AttributeValueObserver.
 */
class CouponObserver
{
    public function deleting(Coupon $coupon): void
    {
        if (! $coupon->canBeDeleted()) {
            throw new CouponHasUsagesException($coupon);
        }
    }
}
