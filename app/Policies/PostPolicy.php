<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\Post;

class PostPolicy
{
    public function viewAny(Admin $actor): bool
    {
        return $actor->can('posts.view');
    }

    public function view(Admin $actor, ?Post $post = null): bool
    {
        return $actor->can('posts.view');
    }

    public function create(Admin $actor): bool
    {
        return $actor->can('posts.create');
    }

    public function update(Admin $actor, ?Post $post = null): bool
    {
        return $actor->can('posts.update');
    }

    public function delete(Admin $actor, ?Post $post = null): bool
    {
        return $actor->can('posts.delete');
    }
}
