<?php

use App\Models\Banner;
use App\Models\BannerTranslation;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('deletes a banner unconditionally, cascading its translations', function () {
    actingAdminWithRole();
    $banner = Banner::factory()->create();
    $translationIds = BannerTranslation::where('banner_id', $banner->id)->pluck('id');

    expect($translationIds)->toHaveCount(2);

    $this->delete(route('admin.banners.destroy', $banner->id))->assertRedirect();

    expect(Banner::find($banner->id))->toBeNull();
    expect(BannerTranslation::whereIn('id', $translationIds)->count())->toBe(0);
});

it('activates and deactivates a banner from the list toggle action', function () {
    actingAdminWithRole();
    $banner = Banner::factory()->create(['is_active' => true]);

    $this->post(route('admin.banners.toggle', $banner->id))->assertRedirect();
    expect($banner->fresh()->is_active)->toBeFalse();

    $this->post(route('admin.banners.toggle', $banner->id))->assertRedirect();
    expect($banner->fresh()->is_active)->toBeTrue();
});
