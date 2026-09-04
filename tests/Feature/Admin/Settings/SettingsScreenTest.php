<?php

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;

uses(RefreshDatabase::class);

it('renders the settings screen for an authorized admin', function () {
    actingAdminWithRole();

    $this->get(route('admin.settings.index'))->assertOk();
});

it('denies a non-permitted admin from viewing the settings screen', function () {
    actingAdminWithRole('support');

    $this->get(route('admin.settings.index'))->assertForbidden();
});

it('displays every defined key across all three groups with its stored value', function () {
    actingAdminWithRole();

    Setting::create(['group' => 'store', 'key' => 'name', 'value' => 'Dersey QA Store', 'type' => 'string']);
    Setting::create(['group' => 'contact', 'key' => 'email', 'value' => 'qa@dersey.test', 'type' => 'string']);
    Setting::create(['group' => 'social', 'key' => 'instagram', 'value' => 'https://instagram.com/dersey-qa', 'type' => 'string']);

    $response = $this->get(route('admin.settings.index'));

    $response->assertOk();
    $response->assertSee('Dersey QA Store');
    $response->assertSee('qa@dersey.test');
    $response->assertSee('https://instagram.com/dersey-qa');
});

it('renders a defined key missing from the database as empty, and creates it on save', function () {
    actingAdminWithRole();

    // No `store.tagline_ar` row exists at all - config('admin-settings')
    // defines it, the database does not.
    expect(Setting::where('group', 'store')->where('key', 'tagline_ar')->exists())->toBeFalse();

    $this->get(route('admin.settings.index'))->assertOk();

    $this->put(route('admin.settings.update'), [
        'group' => 'store',
        'fields' => [
            'name' => 'Dersey',
            'tagline_ar' => 'شعار جديد',
            'tagline_en' => '',
            'currency' => 'EGP',
        ],
    ])->assertRedirect();

    expect(Setting::where('group', 'store')->where('key', 'tagline_ar')->first()?->value)->toBe('شعار جديد');
});

it('excludes maintenance_mode from the screen entirely, and ignores any submission of it', function () {
    actingAdminWithRole();
    Setting::create(['group' => 'store', 'key' => 'maintenance_mode', 'value' => false, 'type' => 'boolean']);

    $this->get(route('admin.settings.index'))->assertOk()->assertDontSee('maintenance_mode');

    // config('admin-settings.store.fields') has no `maintenance_mode` key,
    // so update() never builds a validation rule or a save step for it -
    // submitting it anyway must leave the stored row untouched.
    $this->put(route('admin.settings.update'), [
        'group' => 'store',
        'fields' => [
            'name' => 'Dersey',
            'currency' => 'EGP',
            'maintenance_mode' => '1',
        ],
    ])->assertRedirect();

    expect(Setting::where('group', 'store')->where('key', 'maintenance_mode')->first()?->value)->toBeFalse();
});

it('has no route for creating or deleting a setting', function () {
    expect(Route::has('admin.settings.create'))->toBeFalse();
    expect(Route::has('admin.settings.store'))->toBeFalse();
    expect(Route::has('admin.settings.destroy'))->toBeFalse();
});
