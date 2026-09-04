<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\Setting;

/**
 * Batch 3.6-A decision 2 - no create() or delete() at all: the settings
 * screen only ever reads/writes the fixed keys in config('admin-settings')
 * through SettingsService::set() (an upsert), never creates a genuinely
 * new row through user input, and never deletes one. Auto-discovered by
 * Laravel against App\Models\Setting (the {Model}Policy convention every
 * other policy in this project already relies on) - no explicit
 * registration needed.
 */
class SettingPolicy
{
    public function viewAny(Admin $actor): bool
    {
        return $actor->can('settings.view');
    }

    public function update(Admin $actor, ?Setting $setting = null): bool
    {
        return $actor->can('settings.update');
    }
}
