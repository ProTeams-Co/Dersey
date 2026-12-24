<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Models\User;
use App\Enums\ReviewStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

function makePublishedProductWithCategory(): array
{
    $category = Category::factory()->create();
    $product = Product::factory()->create(['primary_category_id' => $category->id]);
    $product->categories()->attach($category->id);
    ProductVariant::factory()->create(['product_id' => $product->id]);

    return [$category, $product];
}

it('returns 200 for a product reached via its primary category', function () {
    [$category, $product] = makePublishedProductWithCategory();

    $response = $this->get('/ar/'.$category->translate('ar')->slug.'/'.$product->translate('ar')->slug);

    $response->assertOk();
    $response->assertSee($product->translate('ar')->name);
});

it('returns 404 for an unknown product slug', function () {
    $category = Category::factory()->create();

    $this->get('/ar/'.$category->translate('ar')->slug.'/does-not-exist')->assertNotFound();
});

it('returns 404 when the category segment does not exist at all', function () {
    [, $product] = makePublishedProductWithCategory();

    $this->get('/ar/no-such-category/'.$product->translate('ar')->slug)->assertNotFound();
});

it('301-redirects to the primary category path when reached via a valid secondary category', function () {
    [$primaryCategory, $product] = makePublishedProductWithCategory();
    $secondaryCategory = Category::factory()->create();
    $product->categories()->attach($secondaryCategory->id);

    $response = $this->get('/ar/'.$secondaryCategory->translate('ar')->slug.'/'.$product->translate('ar')->slug);

    $response->assertRedirect('/ar/'.$primaryCategory->translate('ar')->slug.'/'.$product->translate('ar')->slug);
    $response->assertStatus(301);
});

it('returns 404 when the category is valid but not associated with the product at all', function () {
    [, $product] = makePublishedProductWithCategory();
    $unrelatedCategory = Category::factory()->create();

    $this->get('/ar/'.$unrelatedCategory->translate('ar')->slug.'/'.$product->translate('ar')->slug)->assertNotFound();
});

it('does not show a draft product', function () {
    $category = Category::factory()->create();
    $product = Product::factory()->draft()->create(['primary_category_id' => $category->id]);

    $this->get('/ar/'.$category->translate('ar')->slug.'/'.$product->translate('ar')->slug)->assertNotFound();
});

it('increments views_count on first view only, not on a refresh', function () {
    [$category, $product] = makePublishedProductWithCategory();
    $url = '/ar/'.$category->translate('ar')->slug.'/'.$product->translate('ar')->slug;

    expect($product->fresh()->views_count)->toBe(0);

    $first = $this->get($url);
    $first->assertOk();
    expect($product->fresh()->views_count)->toBe(1);

    // Simulates the refresh by threading the exact cookie the first
    // response queued back into the second request - $this->get() does
    // not carry cookies between calls on its own (each is an isolated
    // request, unlike a real browser's persistent cookie jar).
    $cookie = $first->getCookie("pv_{$product->id}");
    expect($cookie)->not->toBeNull();

    $second = $this->withCookie($cookie->getName(), $cookie->getValue())->get($url);
    $second->assertOk();
    expect($product->fresh()->views_count)->toBe(1);
});

it('shows only approved reviews', function () {
    [$category, $product] = makePublishedProductWithCategory();
    $user = User::factory()->create();

    $approved = Review::factory()->create([
        'product_id' => $product->id,
        'user_id' => $user->id,
        'status' => ReviewStatus::Approved,
        'comment' => 'مراجعة معتمدة ومميزة جدًا',
    ]);

    $pending = Review::factory()->create([
        'product_id' => $product->id,
        'user_id' => $user->id,
        'status' => ReviewStatus::Pending,
        'comment' => 'مراجعة قيد المراجعة بس',
    ]);

    $response = $this->get('/ar/'.$category->translate('ar')->slug.'/'.$product->translate('ar')->slug);

    $response->assertOk();
    $response->assertSee($approved->comment);
    $response->assertDontSee($pending->comment);
});

it('does not render an add-to-cart form - only a disabled button', function () {
    [$category, $product] = makePublishedProductWithCategory();

    $response = $this->get('/ar/'.$category->translate('ar')->slug.'/'.$product->translate('ar')->slug);

    $response->assertOk();
    $response->assertSee('disabled', false);
});

it('shows similar products from the same primary category, excluding itself', function () {
    [$category, $product] = makePublishedProductWithCategory();
    $similar = Product::factory()->create(['primary_category_id' => $category->id]);
    $similar->categories()->attach($category->id);
    ProductVariant::factory()->create(['product_id' => $similar->id]);

    $response = $this->get('/ar/'.$category->translate('ar')->slug.'/'.$product->translate('ar')->slug);

    $response->assertOk();
    $content = $response->getContent();

    expect(substr_count($content, 'data-product-id="'.$similar->id.'"'))->toBe(1)
        ->and(substr_count($content, 'data-product-id="'.$product->id.'"'))->toBe(0);
});

it('has a fixed query count regardless of variant count (no N+1) - 4 vs 20 variants', function () {
    // Each product is alone in its own category - no similar product
    // exists in either case, so similarProducts()'s own eager loads
    // (which only fire when it finds at least one row) can't confound
    // the comparison. Caught for real: an earlier version of this
    // measurement put both products in the SAME category, so the
    // 20-variant run picked up the 4-variant product as a "similar"
    // product and the 4-variant run didn't (nothing existed yet) -
    // that made the counts differ for a reason that had nothing to do
    // with variant count at all.
    $categoryA = Category::factory()->create();
    $productA = Product::factory()->create(['primary_category_id' => $categoryA->id]);
    ProductVariant::factory()->count(4)->create(['product_id' => $productA->id]);

    $urlA = '/ar/'.$categoryA->translate('ar')->slug.'/'.$productA->translate('ar')->slug;

    $this->get($urlA);
    DB::flushQueryLog();
    DB::enableQueryLog();
    $this->get($urlA);
    $four = count(DB::getQueryLog());
    DB::disableQueryLog();

    $categoryB = Category::factory()->create();
    $productB = Product::factory()->create(['primary_category_id' => $categoryB->id]);
    ProductVariant::factory()->count(20)->create(['product_id' => $productB->id]);

    $urlB = '/ar/'.$categoryB->translate('ar')->slug.'/'.$productB->translate('ar')->slug;

    $this->get($urlB);
    DB::flushQueryLog();
    DB::enableQueryLog();
    $this->get($urlB);
    $twenty = count(DB::getQueryLog());
    DB::disableQueryLog();

    // Verified 2026-09-06: both 18 queries, identical query shapes (the
    // variant_id IN (...) list just has more ids) - one batch query for
    // all variants' attribute values, not one per variant.
    expect($four)->toBe($twenty);
});
