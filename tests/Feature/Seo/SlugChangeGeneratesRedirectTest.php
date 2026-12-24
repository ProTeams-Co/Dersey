<?php

use App\Enums\RedirectStatusCode;
use App\Models\Category;
use App\Models\Product;
use App\Models\Redirect;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('auto-creates a redirect from the old path to the new one when a category slug changes', function () {
    $category = Category::factory()->create();
    $translation = $category->translate('ar');
    $oldSlug = $translation->slug;

    $translation->update(['slug' => 'new-category-slug']);

    $redirect = Redirect::query()->where('from_path', "/ar/{$oldSlug}")->first();

    expect($redirect)->not->toBeNull()
        ->and($redirect->to_path)->toBe('/ar/new-category-slug')
        ->and($redirect->status_code)->toBe(RedirectStatusCode::Permanent)
        ->and($redirect->is_active)->toBeTrue();
});

it('auto-creates a redirect with the category slug in the path when a product slug changes', function () {
    $category = Category::factory()->create();
    $product = Product::factory()->create(['primary_category_id' => $category->id]);
    $translation = $product->translate('ar');
    $oldSlug = $translation->slug;
    $categorySlug = $category->translate('ar')->slug;

    $translation->update(['slug' => 'new-product-slug']);

    $redirect = Redirect::query()->where('from_path', "/ar/{$categorySlug}/{$oldSlug}")->first();

    expect($redirect)->not->toBeNull()
        ->and($redirect->to_path)->toBe("/ar/{$categorySlug}/new-product-slug");
});

it('does not create a redirect when the slug does not actually change', function () {
    $category = Category::factory()->create();
    $translation = $category->translate('ar');

    $translation->update(['name' => 'اسم مختلف تمامًا']);

    expect(Redirect::query()->count())->toBe(0);
});

it('skips redirect generation without error when a product has no primary category', function () {
    // A draft product bypassing the normal publish flow (ProductService::
    // changeStatus() would never let this happen for a Published product -
    // see Product::seoPath()'s docblock) - factory default has no category.
    $product = Product::factory()->create(['primary_category_id' => null]);
    $translation = $product->translate('ar');

    $translation->update(['slug' => 'renamed-without-category']);

    expect(Redirect::query()->count())->toBe(0);
});
