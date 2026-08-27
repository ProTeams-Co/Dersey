<?php

use App\Models\Brand;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('renders the brands index without errors', function () {
    actingAdminWithRole();
    Brand::factory()->count(3)->create();

    $this->get(route('admin.brands.index'))->assertOk();
});

it('creates a brand with translations for both locales', function () {
    actingAdminWithRole();

    $response = $this->post(route('admin.brands.store'), [
        'translations' => [
            'ar' => ['name' => 'براند تجريبي', 'slug' => 'brand-test-ar'],
            'en' => ['name' => 'Test Brand', 'slug' => 'brand-test-en'],
        ],
        'is_active' => '1',
        'is_featured' => '0',
        'sort' => 5,
    ]);

    $response->assertRedirect(route('admin.brands.index'));

    $brand = Brand::first();
    expect($brand)->not->toBeNull()
        ->and($brand->translate('ar')->name)->toBe('براند تجريبي')
        ->and($brand->translate('en')->name)->toBe('Test Brand')
        ->and($brand->is_active)->toBeTrue();
});

it('updates an existing brand', function () {
    actingAdminWithRole();
    $brand = Brand::factory()->create();

    $response = $this->put(route('admin.brands.update', $brand->id), [
        'translations' => [
            'ar' => ['name' => 'اسم محدّث', 'slug' => $brand->translate('ar')->slug],
            'en' => ['name' => 'Updated Name', 'slug' => $brand->translate('en')->slug],
        ],
        'is_active' => '0',
        'is_featured' => '0',
        'sort' => 9,
    ]);

    $response->assertRedirect(route('admin.brands.index'));

    $brand->refresh();
    expect($brand->translate('ar')->name)->toBe('اسم محدّث')
        ->and($brand->is_active)->toBeFalse();
});

it('deletes a brand', function () {
    actingAdminWithRole();
    $brand = Brand::factory()->create();

    $this->delete(route('admin.brands.destroy', $brand->id))
        ->assertRedirect(route('admin.brands.index'));

    expect(Brand::find($brand->id))->toBeNull();
});

it('runs a bulk deactivate action', function () {
    actingAdminWithRole();
    $brands = Brand::factory()->count(3)->create(['is_active' => true]);

    $this->post(route('admin.brands.bulk-action'), [
        'action' => 'deactivate',
        'ids' => $brands->pluck('id')->all(),
    ])->assertRedirect(route('admin.brands.index'));

    expect(Brand::where('is_active', false)->count())->toBe(3);
});

it('denies a non-permitted admin from viewing brands', function () {
    actingAdminWithRole('support');

    $this->get(route('admin.brands.index'))->assertForbidden();
});

/**
 * Batch 3.5-B-fix - promoteUpload(null, ...) returns null, and
 * BrandsController::beforeSave() used to assign that straight into
 * $data['logo'] whenever the field wasn't a fresh upload - wiping an
 * existing logo on any edit that didn't touch the media picker. Fixed by
 * guarding with unset(), same pattern BannersController already used.
 */
it('keeps the existing logo when editing a brand without uploading a new one', function () {
    Storage::fake('public');
    actingAdminWithRole();
    Storage::disk('public')->put('brands/existing-logo.jpg', 'bytes');
    $brand = Brand::factory()->create(['logo' => 'brands/existing-logo.jpg']);

    $this->put(route('admin.brands.update', $brand->id), [
        'translations' => [
            'ar' => ['name' => 'اسم معدّل', 'slug' => $brand->translate('ar')->slug],
            'en' => ['name' => 'Edited name', 'slug' => $brand->translate('en')->slug],
        ],
        'is_active' => '1',
        'is_featured' => '0',
        'sort' => 0,
    ])->assertRedirect();

    expect(DB::table('brands')->where('id', $brand->id)->value('logo'))->toBe('brands/existing-logo.jpg');
});

it('replaces the logo when a new image is actually uploaded', function () {
    Storage::fake('local');
    Storage::fake('public');
    actingAdminWithRole();
    Storage::disk('public')->put('brands/old-logo.jpg', 'old bytes');
    $brand = Brand::factory()->create(['logo' => 'brands/old-logo.jpg']);

    $tempId = \Illuminate\Support\Str::uuid().'.jpg';
    Storage::disk('local')->put('tmp-uploads/'.$tempId, 'new bytes');

    $this->put(route('admin.brands.update', $brand->id), [
        'logo' => $tempId,
        'translations' => [
            'ar' => ['name' => $brand->translate('ar')->name, 'slug' => $brand->translate('ar')->slug],
            'en' => ['name' => $brand->translate('en')->name, 'slug' => $brand->translate('en')->slug],
        ],
        'is_active' => '1',
        'is_featured' => '0',
        'sort' => 0,
    ])->assertRedirect();

    $stored = DB::table('brands')->where('id', $brand->id)->value('logo');
    expect($stored)->not->toBe('brands/old-logo.jpg')
        ->and($stored)->toStartWith('brands/');
    Storage::disk('public')->assertExists($stored);
});
