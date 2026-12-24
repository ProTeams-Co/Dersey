<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('returns 200 and shows a product belonging to the category', function () {
    $category = Category::factory()->create();
    $product = Product::factory()->create(['primary_category_id' => $category->id]);
    $product->categories()->attach($category->id);
    ProductVariant::factory()->create(['product_id' => $product->id]);

    $categorySlug = $category->translate('ar')->slug;

    $response = $this->get("/ar/{$categorySlug}");

    $response->assertOk();
    $response->assertSee($product->translate('ar')->name);
});

it('returns 404 for an unknown category slug', function () {
    $this->get('/ar/does-not-exist')->assertNotFound();
});

it('returns 404 for an inactive category', function () {
    $category = Category::factory()->create(['is_active' => false]);

    $this->get('/ar/'.$category->translate('ar')->slug)->assertNotFound();
});

it('includes products from descendant categories', function () {
    $root = Category::factory()->create();
    $child = Category::factory()->child($root)->create();

    $product = Product::factory()->create(['primary_category_id' => $child->id]);
    $product->categories()->attach($child->id);
    ProductVariant::factory()->create(['product_id' => $product->id]);

    $response = $this->get('/ar/'.$root->translate('ar')->slug);

    $response->assertOk();
    $response->assertSee($product->translate('ar')->name);
});

it('does not show a draft product', function () {
    $category = Category::factory()->create();
    $product = Product::factory()->draft()->create(['primary_category_id' => $category->id]);
    $product->categories()->attach($category->id);

    $response = $this->get('/ar/'.$category->translate('ar')->slug);

    $response->assertOk();
    $response->assertDontSee($product->translate('ar')->name);
});

it('shows the empty state when no products match', function () {
    $category = Category::factory()->create();

    $response = $this->get('/ar/'.$category->translate('ar')->slug);

    $response->assertOk();
    $response->assertSee(__('category.empty_title'));
});

it('filters by price range', function () {
    $category = Category::factory()->create();

    $cheap = Product::factory()->create(['primary_category_id' => $category->id, 'base_price' => 10000]);
    $cheap->categories()->attach($category->id);
    ProductVariant::factory()->create(['product_id' => $cheap->id]);

    $expensive = Product::factory()->create(['primary_category_id' => $category->id, 'base_price' => 500000]);
    $expensive->categories()->attach($category->id);
    ProductVariant::factory()->create(['product_id' => $expensive->id]);

    $slug = $category->translate('ar')->slug;
    $response = $this->get("/ar/{$slug}?price_max=200");

    $response->assertOk();
    preg_match_all('/data-product-id="(\d+)"/', $response->getContent(), $matches);
    $ids = array_map('intval', $matches[1]);
    expect($ids)->toContain($cheap->id)->not->toContain($expensive->id);
});

it('filters by availability (in_stock)', function () {
    $category = Category::factory()->create();

    $inStock = Product::factory()->create(['primary_category_id' => $category->id]);
    $inStock->categories()->attach($category->id);
    ProductVariant::factory()->create(['product_id' => $inStock->id, 'stock_quantity' => 5]);

    $outOfStock = Product::factory()->create(['primary_category_id' => $category->id]);
    $outOfStock->categories()->attach($category->id);
    ProductVariant::factory()->outOfStock()->create(['product_id' => $outOfStock->id]);

    $slug = $category->translate('ar')->slug;
    $response = $this->get("/ar/{$slug}?in_stock=1");

    $response->assertOk();
    preg_match_all('/data-product-id="(\d+)"/', $response->getContent(), $matches);
    $ids = array_map('intval', $matches[1]);
    expect($ids)->toContain($inStock->id)->not->toContain($outOfStock->id);
});

it('sorts by price ascending', function () {
    $category = Category::factory()->create();

    $expensive = Product::factory()->create(['primary_category_id' => $category->id, 'base_price' => 500000]);
    $expensive->categories()->attach($category->id);
    ProductVariant::factory()->create(['product_id' => $expensive->id]);

    $cheap = Product::factory()->create(['primary_category_id' => $category->id, 'base_price' => 10000]);
    $cheap->categories()->attach($category->id);
    ProductVariant::factory()->create(['product_id' => $cheap->id]);

    $slug = $category->translate('ar')->slug;
    $response = $this->get("/ar/{$slug}?sort=price_asc");

    $response->assertOk();
    $content = $response->getContent();

    // By id, not name: the factory picks names at random, so both products
    // can end up with the same one.
    preg_match_all('/data-product-id="(\d+)"/', $content, $matches);
    expect(array_map('intval', $matches[1]))->toBe([$cheap->id, $expensive->id]);
});

it('has a fixed query count regardless of product count (no N+1) - 12 vs 48, the page size boundary', function () {
    $category = Category::factory()->create();

    Product::factory()->count(12)->create(['primary_category_id' => $category->id])->each(function (Product $product) use ($category) {
        $product->categories()->attach($category->id);
        ProductVariant::factory()->create(['product_id' => $product->id]);
    });

    $slug = $category->translate('ar')->slug;

    $this->get("/ar/{$slug}?per_page=12");
    DB::flushQueryLog();
    DB::enableQueryLog();
    $this->get("/ar/{$slug}?per_page=12");
    $twelve = count(DB::getQueryLog());
    DB::disableQueryLog();

    Product::factory()->count(36)->create(['primary_category_id' => $category->id])->each(function (Product $product) use ($category) {
        $product->categories()->attach($category->id);
        ProductVariant::factory()->create(['product_id' => $product->id]);
    });

    $this->get("/ar/{$slug}?per_page=48");
    DB::flushQueryLog();
    DB::enableQueryLog();
    $this->get("/ar/{$slug}?per_page=48");
    $fortyEight = count(DB::getQueryLog());
    DB::disableQueryLog();

    // Verified 2026-09-06: both 20 queries, identical query shapes (just
    // more ids in each IN (...) list) - proper batch eager loading, not
    // one query per product.
    expect($twelve)->toBe($fortyEight);
});

it('never queries stock_quantity through a cache (in_stock filter reads live)', function () {
    $category = Category::factory()->create();
    $product = Product::factory()->create(['primary_category_id' => $category->id]);
    $product->categories()->attach($category->id);
    $variant = ProductVariant::factory()->create(['product_id' => $product->id, 'stock_quantity' => 5]);

    $slug = $category->translate('ar')->slug;

    $this->get("/ar/{$slug}?in_stock=1")->assertSee($product->translate('ar')->name);

    $variant->update(['stock_quantity' => 0]);

    $this->get("/ar/{$slug}?in_stock=1")->assertDontSee($product->translate('ar')->name);
});
