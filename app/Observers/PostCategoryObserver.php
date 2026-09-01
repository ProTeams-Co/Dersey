<?php

namespace App\Observers;

use App\Exceptions\PostCategoryHasPostsException;
use App\Models\PostCategory;

/**
 * Same pattern as CategoryObserver/CouponObserver - delegates the actual
 * check to PostCategory::canBeDeleted() so the admin UI's disabled-button
 * logic and this hard enforcement can never check two different things.
 */
class PostCategoryObserver
{
    public function deleting(PostCategory $category): void
    {
        if (! $category->canBeDeleted()) {
            throw new PostCategoryHasPostsException($category);
        }
    }
}
