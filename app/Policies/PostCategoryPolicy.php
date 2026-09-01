<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\PostCategory;

/**
 * Batch 3.5-C1 decision - checks posts.* (RolePermissionSeeder's own
 * RESOURCES list), not a separate post-categories.* resource - blog
 * categories/tags are sub-concerns of the posts screen, not independent
 * admin-panel resources with their own access-control story.
 */
class PostCategoryPolicy
{
    public function viewAny(Admin $actor): bool
    {
        return $actor->can('posts.view');
    }

    public function view(Admin $actor, ?PostCategory $category = null): bool
    {
        return $actor->can('posts.view');
    }

    public function create(Admin $actor): bool
    {
        return $actor->can('posts.create');
    }

    public function update(Admin $actor, ?PostCategory $category = null): bool
    {
        return $actor->can('posts.update');
    }

    public function delete(Admin $actor, ?PostCategory $category = null): bool
    {
        return $actor->can('posts.delete');
    }
}
