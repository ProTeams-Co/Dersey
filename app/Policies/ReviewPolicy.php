<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\Review;

/**
 * Batch 3.5-C2 decision - no create() or delete() at all, same reasoning
 * OrderPolicy's own docblock gives for orders: reviews are never created by
 * an admin (customer-authored content) and never deleted (decision 2 -
 * Review has no SoftDeletes, so a real delete would be unrecoverable;
 * ReviewStatus::Rejected is the only "removal" this screen offers). update()
 * covers everything this screen writes: status transitions and the reply.
 */
class ReviewPolicy
{
    public function viewAny(Admin $actor): bool
    {
        return $actor->can('reviews.view');
    }

    public function view(Admin $actor, ?Review $review = null): bool
    {
        return $actor->can('reviews.view');
    }

    public function update(Admin $actor, ?Review $review = null): bool
    {
        return $actor->can('reviews.update');
    }
}
