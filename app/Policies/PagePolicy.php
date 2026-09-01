<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\Page;

class PagePolicy
{
    public function viewAny(Admin $actor): bool
    {
        return $actor->can('pages.view');
    }

    public function view(Admin $actor, ?Page $page = null): bool
    {
        return $actor->can('pages.view');
    }

    public function create(Admin $actor): bool
    {
        return $actor->can('pages.create');
    }

    public function update(Admin $actor, ?Page $page = null): bool
    {
        return $actor->can('pages.update');
    }

    public function delete(Admin $actor, ?Page $page = null): bool
    {
        return $actor->can('pages.delete');
    }
}
