<?php

/*
|--------------------------------------------------------------------------
| Admin Settings Screen — Field Definitions
|--------------------------------------------------------------------------
|
| Batch 3.6-A decision 1 - the single, centralized definition of every
| `settings` row this admin screen is allowed to read or write. A key not
| listed here is invisible to the screen entirely: SettingsController's
| update() only ever iterates the fields defined for the submitted group,
| so an unlisted key in the request body is silently ignored (never
| reaches SettingsService::set()), and an unlisted key already in the
| database is simply never rendered.
|
| A free-form "add any key you want" screen would mean any code elsewhere
| reading setting('store.name') could find it deleted/renamed from here
| with no warning - the fixed list is what prevents that, not a policy
| check or a migration constraint.
|
| Placed here (config), not a constant on SettingsController, for the same
| reason config/admin-menu.php is a config file and not a controller
| constant: it is a data-driven definition (label/type/validation per
| field) an admin-facing screen renders directly, not application logic -
| config is where this project already puts that shape of thing.
|
| Every key below matches Database\Seeders\SettingSeeder exactly (read
| directly from that file, not from memory) EXCEPT `store.maintenance_mode`
| - deliberately excluded (Batch 3.6-A decision 2): the toggle does not
| gate anything yet (no middleware, no front-end to lock), so exposing it
| here would be a control that lies about having an effect. The row stays
| in the database and in SettingSeeder untouched; only this screen's
| definition omits it.
|
*/

return [
    'store' => [
        'label' => 'admin.settings.group_store',
        'fields' => [
            'name' => [
                'type' => 'string',
                'rules' => ['required', 'string', 'max:255'],
            ],
            'tagline_ar' => [
                'type' => 'string',
                'rules' => ['nullable', 'string', 'max:255'],
            ],
            'tagline_en' => [
                'type' => 'string',
                'rules' => ['nullable', 'string', 'max:255'],
            ],
            // Decision 3 - editable here despite CLAUDE.md describing a
            // single-currency store "not because it is expected to ever
            // change" (SettingSeeder's own comment) - nothing in the
            // codebase reads this setting dynamically yet (Money/`money()`
            // are not driven by it), so editing it here has no runtime
            // effect either way. Included because it IS a real seeded key
            // this batch's own rule 1.4/1.5 covers, not excluded the way
            // maintenance_mode was - that exclusion was because the field
            // actively misleads (looks like it works, doesn't), not
            // because a field is currently inert.
            'currency' => [
                'type' => 'string',
                'rules' => ['required', 'string', 'max:10'],
            ],
        ],
    ],

    'contact' => [
        'label' => 'admin.settings.group_contact',
        'fields' => [
            'email' => [
                'type' => 'email',
                'rules' => ['required', 'email', 'max:255'],
            ],
            // Decision (own judgment, see closing report) - NOT Egypt's
            // strict 11-digit mobile format (01[0125]xxxxxxxx). This field
            // is the STORE's own published contact number, and
            // SettingSeeder's real fallback value is '19000' - a 5-digit
            // corporate hotline, not a mobile number. A strict mobile-only
            // regex would reject the project's own real, currently-seeded
            // value the first time this tab is saved without ever
            // touching the phone field.
            'phone' => [
                'type' => 'phone',
                'rules' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s]{5,20}$/'],
            ],
            'address_ar' => [
                'type' => 'string',
                'rules' => ['nullable', 'string', 'max:500'],
            ],
            'address_en' => [
                'type' => 'string',
                'rules' => ['nullable', 'string', 'max:500'],
            ],
        ],
    ],

    'social' => [
        'label' => 'admin.settings.group_social',
        'fields' => [
            // Plain `url` - unlike banners.link (Batch 3.5-B), a social
            // profile link is always a full external URL, never an
            // internal path, so there is no reason for banners.link's
            // custom internal-path-or-external-url regex here.
            'instagram' => [
                'type' => 'url',
                'rules' => ['nullable', 'url', 'max:255'],
            ],
            'facebook' => [
                'type' => 'url',
                'rules' => ['nullable', 'url', 'max:255'],
            ],
            'x' => [
                'type' => 'url',
                'rules' => ['nullable', 'url', 'max:255'],
            ],
        ],
    ],
];
