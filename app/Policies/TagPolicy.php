<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\Tag;

/**
 * Checks posts.* - same reasoning as PostCategoryPolicy (tags are a
 * sub-concern of the posts screen, not an independent resource).
 */
class TagPolicy
{
    public function viewAny(Admin $actor): bool
    {
        return $actor->can('posts.view');
    }

    public function view(Admin $actor, ?Tag $tag = null): bool
    {
        return $actor->can('posts.view');
    }

    public function create(Admin $actor): bool
    {
        return $actor->can('posts.create');
    }

    public function update(Admin $actor, ?Tag $tag = null): bool
    {
        return $actor->can('posts.update');
    }

    public function delete(Admin $actor, ?Tag $tag = null): bool
    {
        return $actor->can('posts.delete');
    }
}
