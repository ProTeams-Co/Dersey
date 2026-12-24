<?php

use App\Models\Attribute;
use App\Models\AttributeValue;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;

/**
 * Batch 4.3's own category page filters build raw SQL (whereRaw for
 * stock_quantity - reserved_quantity, manual pivot joins for attribute
 * facets, a nested-set descendants() subtree) that CLAUDE.md §18 flags as
 * exactly the class of thing SQLite tolerates but MySQL does not - so this
 * runs against a real MySQL connection (phpunit.mysql.xml), not the
 * default SQLite suite.
 *
 * Every assertion below keys off data-product-id="{id}" markup, never a
 * translated product name - ProductTranslationFactory draws names from a
 * small closed word pool (8 items x 6 adjectives, no uniqueness), so two
 * factory-created products in the same test can and do collide on name.
 * Caught for real: an earlier version of the price-range test below
 * asserted against ->name and failed on a genuine collision, not a filter
 * bug.
 */
uses(RefreshDatabase::class)->group('mysql-critical');

function categoryPageProductIds(string $content): array
{
    preg_match_all('/data-product-id="(\d+)"/', $content, $matches);

    return array_map('intval', $matches[1]);
}

it('filters by an inclusive price range using real values', function () {
    $category = Category::factory()->create();

    $cheap = Product::factory()->create(['primary_category_id' => $category->id, 'base_price' => 10000]);
    $cheap->categories()->attach($category->id);
    ProductVariant::factory()->create(['product_id' => $cheap->id]);

    $mid = Product::factory()->create(['primary_category_id' => $category->id, 'base_price' => 20000]);
    $mid->categories()->attach($category->id);
    ProductVariant::factory()->create(['product_id' => $mid->id]);

    $expensive = Product::factory()->create(['primary_category_id' => $category->id, 'base_price' => 50000]);
    $expensive->categories()->attach($category->id);
    ProductVariant::factory()->create(['product_id' => $expensive->id]);

    $slug = $category->translate('ar')->slug;

    $response = $this->get("/ar/{$slug}?price_min=150&price_max=250");
    $response->assertOk();

    $ids = categoryPageProductIds($response->getContent());

    expect($ids)->not->toContain($cheap->id)
        ->and($ids)->toContain($mid->id)
        ->and($ids)->not->toContain($expensive->id);
});

it('filters by a non-variant attribute value through the product_attribute_value pivot join', function () {
    $category = Category::factory()->create();
    $attribute = Attribute::factory()->create(['is_variant' => false, 'is_filterable' => true]);
    $material = AttributeValue::factory()->create(['attribute_id' => $attribute->id]);
    $otherMaterial = AttributeValue::factory()->create(['attribute_id' => $attribute->id]);

    $cotton = Product::factory()->create(['primary_category_id' => $category->id]);
    $cotton->categories()->attach($category->id);
    $cotton->attributeValues()->attach($material->id);
    ProductVariant::factory()->create(['product_id' => $cotton->id]);

    $silk = Product::factory()->create(['primary_category_id' => $category->id]);
    $silk->categories()->attach($category->id);
    $silk->attributeValues()->attach($otherMaterial->id);
    ProductVariant::factory()->create(['product_id' => $silk->id]);

    $slug = $category->translate('ar')->slug;

    $response = $this->get("/ar/{$slug}?attr[{$attribute->id}][]={$material->id}");
    $response->assertOk();

    $ids = categoryPageProductIds($response->getContent());

    expect($ids)->toContain($cotton->id)
        ->and($ids)->not->toContain($silk->id);
});

it('filters by a variant attribute value through the product_variant_values pivot join', function () {
    $category = Category::factory()->create();
    $colorAttribute = Attribute::factory()->color()->create(['is_filterable' => true]);
    $red = AttributeValue::factory()->create(['attribute_id' => $colorAttribute->id]);
    $blue = AttributeValue::factory()->create(['attribute_id' => $colorAttribute->id]);

    $redProduct = Product::factory()->create(['primary_category_id' => $category->id]);
    $redProduct->categories()->attach($category->id);
    $redVariant = ProductVariant::factory()->create(['product_id' => $redProduct->id]);
    $redVariant->syncOptionValues([$red->id]);

    $blueProduct = Product::factory()->create(['primary_category_id' => $category->id]);
    $blueProduct->categories()->attach($category->id);
    $blueVariant = ProductVariant::factory()->create(['product_id' => $blueProduct->id]);
    $blueVariant->syncOptionValues([$blue->id]);

    $slug = $category->translate('ar')->slug;

    $response = $this->get("/ar/{$slug}?attr[{$colorAttribute->id}][]={$red->id}");
    $response->assertOk();

    $ids = categoryPageProductIds($response->getContent());

    expect($ids)->toContain($redProduct->id)
        ->and($ids)->not->toContain($blueProduct->id);
});

it('filters availability with a raw stock_quantity - reserved_quantity expression, read live', function () {
    $category = Category::factory()->create();

    $inStock = Product::factory()->create(['primary_category_id' => $category->id]);
    $inStock->categories()->attach($category->id);
    ProductVariant::factory()->create(['product_id' => $inStock->id, 'stock_quantity' => 10, 'reserved_quantity' => 3]);

    $reservedOut = Product::factory()->create(['primary_category_id' => $category->id]);
    $reservedOut->categories()->attach($category->id);
    ProductVariant::factory()->create(['product_id' => $reservedOut->id, 'stock_quantity' => 5, 'reserved_quantity' => 5]);

    $zeroStock = Product::factory()->create(['primary_category_id' => $category->id]);
    $zeroStock->categories()->attach($category->id);
    ProductVariant::factory()->create(['product_id' => $zeroStock->id, 'stock_quantity' => 0, 'reserved_quantity' => 0]);

    $slug = $category->translate('ar')->slug;

    $response = $this->get("/ar/{$slug}?in_stock=1");
    $response->assertOk();

    $ids = categoryPageProductIds($response->getContent());

    expect($ids)->toContain($inStock->id)
        ->and($ids)->not->toContain($reservedOut->id)
        ->and($ids)->not->toContain($zeroStock->id);
});

it('includes products from every descendant category via the nested set, not just direct children', function () {
    $root = Category::factory()->create();
    $branch = Category::factory()->child($root)->create();
    $leaf = Category::factory()->child($branch)->create();

    $rootProduct = Product::factory()->create(['primary_category_id' => $root->id]);
    $rootProduct->categories()->attach($root->id);
    ProductVariant::factory()->create(['product_id' => $rootProduct->id]);

    $leafProduct = Product::factory()->create(['primary_category_id' => $leaf->id]);
    $leafProduct->categories()->attach($leaf->id);
    ProductVariant::factory()->create(['product_id' => $leafProduct->id]);

    $outsideCategory = Category::factory()->create();
    $outsideProduct = Product::factory()->create(['primary_category_id' => $outsideCategory->id]);
    $outsideProduct->categories()->attach($outsideCategory->id);
    ProductVariant::factory()->create(['product_id' => $outsideProduct->id]);

    $rootSlug = $root->translate('ar')->slug;

    $response = $this->get("/ar/{$rootSlug}");
    $response->assertOk();

    $ids = categoryPageProductIds($response->getContent());

    expect($ids)->toContain($rootProduct->id)
        ->and($ids)->toContain($leafProduct->id)
        ->and($ids)->not->toContain($outsideProduct->id);
});

/**
 * Fetches two consecutive per_page=48 pages under $sort and returns
 * [$pageOneIds, $pageTwoIds] so the caller can assert on them. Shared by
 * every tied-value sort scenario below (price_desc, best_selling, the
 * default "newest" sort) - CategoryController::applySort() has one ORDER
 * BY per branch, and none of them had a tiebreaker before this task.
 *
 * $test is the Pest test case instance ($this inside the calling it()
 * closure) - a plain top-level function has no object context of its own
 * to resolve $this->get() against, so it has to be passed in explicitly.
 *
 * @return array{0: list<int>, 1: list<int>}
 */
function fetchTwoPagesUnderTiedSort($test, Category $category, string $sort): array
{
    $slug = $category->translate('ar')->slug;

    $pageOneIds = categoryPageProductIds($test->get("/ar/{$slug}?sort={$sort}&per_page=48&page=1")->getContent());
    $pageTwoIds = categoryPageProductIds($test->get("/ar/{$slug}?sort={$sort}&per_page=48&page=2")->getContent());

    return [$pageOneIds, $pageTwoIds];
}

it('does not duplicate or drop a row across pages when 50 products tie on base_price, sorted descending', function () {
    $category = Category::factory()->create();

    // All 50 rows share the IDENTICAL base_price - MySQL gives no
    // ordering guarantee among rows that tie on the ORDER BY column
    // alone, unlike SQLite which happens to return insertion order often
    // enough to hide this (CLAUDE.md §18's own warning, and the exact bug
    // class §19 already documents for ProductsTable's id-tiebreaker fix).
    $products = Product::factory()->count(50)->create([
        'primary_category_id' => $category->id,
        'base_price' => 99900,
    ]);

    $products->each(function (Product $product) use ($category) {
        $product->categories()->attach($category->id);
        ProductVariant::factory()->create(['product_id' => $product->id]);
    });

    [$pageOneIds, $pageTwoIds] = fetchTwoPagesUnderTiedSort($this, $category, 'price_desc');
    $allIds = array_merge($pageOneIds, $pageTwoIds);

    expect(count($pageOneIds))->toBe(48)
        ->and(count($pageTwoIds))->toBe(2)
        ->and(count($allIds))->toBe(count(array_unique($allIds)))
        ->and(count(array_unique($allIds)))->toBe(50);
});

it('does not duplicate or drop a row across pages when 50 products tie on sold_count (best_selling sort)', function () {
    $category = Category::factory()->create();

    $products = Product::factory()->count(50)->create([
        'primary_category_id' => $category->id,
        'sold_count' => 7,
    ]);

    $products->each(function (Product $product) use ($category) {
        $product->categories()->attach($category->id);
        ProductVariant::factory()->create(['product_id' => $product->id]);
    });

    [$pageOneIds, $pageTwoIds] = fetchTwoPagesUnderTiedSort($this, $category, 'best_selling');
    $allIds = array_merge($pageOneIds, $pageTwoIds);

    expect(count($pageOneIds))->toBe(48)
        ->and(count($pageTwoIds))->toBe(2)
        ->and(count($allIds))->toBe(count(array_unique($allIds)))
        ->and(count(array_unique($allIds)))->toBe(50);
});

it('does not duplicate or drop a row across pages when 50 products tie on published_at (default "newest" sort)', function () {
    $category = Category::factory()->create();

    $publishedAt = now()->subDay();

    $products = Product::factory()->count(50)->create([
        'primary_category_id' => $category->id,
        'published_at' => $publishedAt,
    ]);

    $products->each(function (Product $product) use ($category) {
        $product->categories()->attach($category->id);
        ProductVariant::factory()->create(['product_id' => $product->id]);
    });

    [$pageOneIds, $pageTwoIds] = fetchTwoPagesUnderTiedSort($this, $category, 'newest');
    $allIds = array_merge($pageOneIds, $pageTwoIds);

    expect(count($pageOneIds))->toBe(48)
        ->and(count($pageTwoIds))->toBe(2)
        ->and(count($allIds))->toBe(count(array_unique($allIds)))
        ->and(count(array_unique($allIds)))->toBe(50);
});
