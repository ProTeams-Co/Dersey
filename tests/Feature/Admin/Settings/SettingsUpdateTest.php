<?php

use App\Models\Setting;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('saves only the submitted tab\'s keys, leaving other tabs\' keys untouched', function () {
    actingAdminWithRole();
    Setting::create(['group' => 'store', 'key' => 'name', 'value' => 'Old Name', 'type' => 'string']);
    Setting::create(['group' => 'contact', 'key' => 'email', 'value' => 'old@dersey.test', 'type' => 'string']);

    $this->put(route('admin.settings.update'), [
        'group' => 'store',
        'fields' => [
            'name' => 'New Name',
            'currency' => 'EGP',
        ],
    ])->assertRedirect();

    expect(Setting::where('group', 'store')->where('key', 'name')->first()->value)->toBe('New Name');
    expect(Setting::where('group', 'contact')->where('key', 'email')->first()->value)->toBe('old@dersey.test');
});

it('ignores an undefined key in the request - no new row is created', function () {
    actingAdminWithRole();

    $this->put(route('admin.settings.update'), [
        'group' => 'store',
        'fields' => [
            'name' => 'Dersey',
            'currency' => 'EGP',
            'not_a_real_setting' => 'should never be stored',
        ],
    ])->assertRedirect();

    expect(Setting::where('key', 'not_a_real_setting')->exists())->toBeFalse();
});

it('rejects an invalid email with a 422', function () {
    actingAdminWithRole();

    // Matches how the real screen submits (x-admin.form -> core/ajax.js,
    // sent as XHR) - Laravel only responds 422 to a validation failure
    // when the request itself asks for JSON; a plain form POST/PUT gets
    // the default 302-redirect-with-errors behavior instead.
    $this->putJson(route('admin.settings.update'), [
        'group' => 'contact',
        'fields' => [
            'email' => 'not-an-email',
            'phone' => '19000',
        ],
    ])->assertStatus(422)->assertJsonValidationErrors('fields.email');
});

it('rejects an invalid url with a 422', function () {
    actingAdminWithRole();

    $this->putJson(route('admin.settings.update'), [
        'group' => 'social',
        'fields' => [
            'instagram' => 'not a url',
        ],
    ])->assertStatus(422)->assertJsonValidationErrors('fields.instagram');
});

it('stores a boolean field as a real boolean, not a string', function () {
    actingAdminWithRole();

    // No key in the real config('admin-settings') is type=boolean right
    // now (maintenance_mode was deliberately excluded, decision 2) - this
    // proves the generic boolean-handling branch in
    // SettingsController::update() itself (`$request->boolean()` +
    // SettingsService::set()'s own type inference), independent of
    // whether any field currently uses it, via a synthetic field
    // definition scoped to this test only.
    config(['admin-settings.store.fields.qa_flag' => [
        'type' => 'boolean',
        'rules' => ['nullable', 'boolean'],
    ]]);

    $this->put(route('admin.settings.update'), [
        'group' => 'store',
        'fields' => [
            'name' => 'Dersey',
            'currency' => 'EGP',
            'qa_flag' => '1',
        ],
    ])->assertRedirect();

    $row = DB::table('settings')->where('group', 'store')->where('key', 'qa_flag')->first();

    expect($row->type)->toBe('boolean');
    // The `value` column is cast to json - json_encode(true) is the raw
    // string "true" with no quotes; json_encode("1") would be the
    // quoted string '"1"'. Reading through DB::table() bypasses the
    // model cast, so this proves a real PHP bool was stored, not the
    // literal request string "1".
    expect($row->value)->toBe('true');
});

it('makes SettingsService::get() return the new value immediately after a save from the screen', function () {
    actingAdminWithRole();
    Setting::create(['group' => 'store', 'key' => 'name', 'value' => 'Old Name', 'type' => 'string']);

    $service = app(SettingsService::class);
    expect($service->get('store.name'))->toBe('Old Name');

    $this->put(route('admin.settings.update'), [
        'group' => 'store',
        'fields' => [
            'name' => 'Brand New Name',
            'currency' => 'EGP',
        ],
    ])->assertRedirect();

    // Proves SettingObserver fires through the controller's own save path
    // (SettingsService::set() -> Setting::updateOrCreate()), not just on
    // a direct model save in isolation.
    expect($service->get('store.name'))->toBe('Brand New Name');
});

it('denies an admin without settings.update from saving, even with settings.view', function () {
    actingAdminWithRole('support');

    $this->put(route('admin.settings.update'), [
        'group' => 'store',
        'fields' => [
            'name' => 'Hijacked',
            'currency' => 'EGP',
        ],
    ])->assertForbidden();

    expect(Setting::where('group', 'store')->where('key', 'name')->exists())->toBeFalse();
});
