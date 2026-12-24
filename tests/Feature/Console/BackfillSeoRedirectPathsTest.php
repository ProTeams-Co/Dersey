<?php

use App\Enums\RedirectStatusCode;
use App\Models\Category;
use App\Models\Product;
use App\Models\Redirect;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('converts an old-convention category redirect to the flat path', function () {
    $category = Category::factory()->create();
    $slug = $category->translate('ar')->slug;

    Redirect::create([
        'from_path' => "/ar/categories/old-{$slug}",
        'to_path' => "/ar/categories/{$slug}",
        'status_code' => RedirectStatusCode::Permanent,
        'is_active' => true,
    ]);

    $this->artisan('redirects:backfill-seo-paths')->assertSuccessful();

    expect(Redirect::query()->where('from_path', "/ar/old-{$slug}")->where('to_path', "/ar/{$slug}")->exists())->toBeTrue()
        ->and(Redirect::query()->where('from_path', "/ar/categories/old-{$slug}")->exists())->toBeFalse();
});

it('converts an old-convention product redirect using the product current primary category', function () {
    $category = Category::factory()->create();
    $product = Product::factory()->create(['primary_category_id' => $category->id]);
    $categorySlug = $category->translate('ar')->slug;
    $productSlug = $product->translate('ar')->slug;

    Redirect::create([
        'from_path' => '/ar/products/old-product-slug',
        'to_path' => "/ar/products/{$productSlug}",
        'status_code' => RedirectStatusCode::Permanent,
        'is_active' => true,
    ]);

    $this->artisan('redirects:backfill-seo-paths')->assertSuccessful();

    // A product path is 3 segments (/{locale}/{category-slug}/{product-slug}),
    // not 2 - the "old-product-slug" piece from the legacy /products/{slug}
    // row is preserved as the slug, with the category now prefixed in.
    $redirect = Redirect::query()->where('from_path', "/ar/{$categorySlug}/old-product-slug")->first();

    expect($redirect)->not->toBeNull()
        ->and($redirect->to_path)->toBe("/ar/{$categorySlug}/{$productSlug}");
});

it('is idempotent - running it twice does not change an already-converted row again', function () {
    $category = Category::factory()->create();
    $slug = $category->translate('ar')->slug;

    Redirect::create([
        'from_path' => "/ar/categories/old-{$slug}",
        'to_path' => "/ar/categories/{$slug}",
        'status_code' => RedirectStatusCode::Permanent,
        'is_active' => true,
    ]);

    $this->artisan('redirects:backfill-seo-paths')->assertSuccessful();
    $afterFirstRun = Redirect::query()->where('from_path', "/ar/old-{$slug}")->first();

    $this->artisan('redirects:backfill-seo-paths')->assertSuccessful();
    $afterSecondRun = Redirect::query()->where('from_path', "/ar/old-{$slug}")->first();

    expect($afterSecondRun->to_path)->toBe($afterFirstRun->to_path)
        ->and(Redirect::query()->count())->toBe(1);
});

it('skips (does not touch) a redirect whose product can no longer be resolved', function () {
    Redirect::create([
        'from_path' => '/ar/products/vanished-slug',
        'to_path' => '/ar/products/also-vanished-slug',
        'status_code' => RedirectStatusCode::Permanent,
        'is_active' => true,
    ]);

    $this->artisan('redirects:backfill-seo-paths')->assertSuccessful();

    expect(Redirect::query()->where('from_path', '/ar/products/vanished-slug')->exists())->toBeTrue();
});

it('leaves unrelated redirects (not in the old convention) completely untouched', function () {
    Redirect::create([
        'from_path' => '/ar/old-about',
        'to_path' => '/ar/about-us',
        'status_code' => RedirectStatusCode::Permanent,
        'is_active' => true,
    ]);

    $this->artisan('redirects:backfill-seo-paths')->assertSuccessful();

    expect(Redirect::query()->where('from_path', '/ar/old-about')->where('to_path', '/ar/about-us')->exists())->toBeTrue();
});
