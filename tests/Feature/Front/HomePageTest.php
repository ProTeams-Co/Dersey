<?php

use App\Enums\BannerPosition;
use App\Enums\PostStatus;
use App\Models\Banner;
use App\Models\Post;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('returns 200 for /ar and /en', function () {
    $this->get('/ar')->assertOk();
    $this->get('/en')->assertOk();
});

it('displays real products from the database', function () {
    $product = Product::factory()->create(['is_featured' => true]);
    ProductVariant::factory()->create(['product_id' => $product->id]);

    $response = $this->get('/ar');

    $response->assertOk();
    $response->assertSee($product->translate('ar')->name);
});

it('does not show a draft product', function () {
    $product = Product::factory()->draft()->create(['is_featured' => true]);

    $response = $this->get('/ar');

    $response->assertOk();
    $response->assertDontSee($product->translate('ar')->name);
});

it('caps featured and new products at 8', function () {
    Product::factory()->count(10)->create(['is_featured' => true, 'is_new' => true]);

    $response = $this->get('/ar');
    $featuredCount = substr_count($response->getContent(), 'data-product-id');

    // Both sections render (featured + new), same 10 products in each -
    // 8 + 8 = 16 markers, never 10 + 10 = 20.
    expect($featuredCount)->toBe(16);
});

it('hides a section entirely when it has no data - no empty state markup', function () {
    // Nothing seeded at all: no banners, no products, no posts.
    $response = $this->get('/ar');

    $response->assertOk();
    $response->assertDontSee(__('home.featured_heading'));
    $response->assertDontSee(__('home.new_heading'));
    $response->assertDontSee(__('home.blog_heading'));
});

it('shows the Hero banner with its correct translation', function () {
    $banner = Banner::factory()->create(['position' => BannerPosition::Hero]);

    $response = $this->get('/ar');

    $response->assertOk();
    $response->assertSee($banner->translate('ar')->title);

    $enResponse = $this->get('/en');
    $enResponse->assertSee($banner->translate('en')->title);
});

it('does not show an inactive or out-of-schedule banner', function () {
    Banner::factory()->create(['position' => BannerPosition::Hero, 'is_active' => false]);
    $expired = Banner::factory()->expired()->create(['position' => BannerPosition::Mid]);
    $notStarted = Banner::factory()->notStartedYet()->create(['position' => BannerPosition::Footer]);

    $response = $this->get('/ar');

    $response->assertOk();
    $response->assertDontSee($expired->translate('ar')->title);
    $response->assertDontSee($notStarted->translate('ar')->title);
});

it('shows all 3 banner positions correctly from a single merged query', function () {
    $hero = Banner::factory()->create(['position' => BannerPosition::Hero]);
    $mid = Banner::factory()->create(['position' => BannerPosition::Mid, 'link' => 'https://example.com']);
    $footer = Banner::factory()->create(['position' => BannerPosition::Footer, 'link' => 'https://example.com']);

    DB::flushQueryLog();
    DB::enableQueryLog();
    $response = $this->get('/ar');
    $bannerQueries = collect(DB::getQueryLog())->filter(
        fn ($q) => str_contains($q['query'], 'from "banners"') || str_contains($q['query'], 'from `banners`')
    );
    DB::disableQueryLog();

    $response->assertOk();
    $response->assertSee($hero->translate('ar')->title);
    // Mid/footer banners only render their `alt` as visible markup (an
    // <img alt="...">, no title/subtitle text) - see home.blade.php.
    $response->assertSee($mid->translate('ar')->alt, false);
    $response->assertSee($footer->translate('ar')->alt, false);
    // One query for all 3 positions, not one per position.
    expect($bannerQueries)->toHaveCount(1);
});

it('does not show a Category-position banner anywhere on the home page', function () {
    $categoryBanner = Banner::factory()->create(['position' => BannerPosition::Category]);

    $response = $this->get('/ar');

    $response->assertOk();
    $response->assertDontSee($categoryBanner->translate('ar')->title);
});

it('shares the exact same category source as the header - no extra query for the home page section', function () {
    \App\Models\Category::factory()->count(3)->create();

    DB::flushQueryLog();
    DB::enableQueryLog();
    $this->get('/ar');
    $categoryQueries = collect(DB::getQueryLog())->filter(
        fn ($q) => str_contains($q['query'], 'categories') || str_contains($q['query'], 'category_translations')
    );
    DB::disableQueryLog();

    // Same 2-query cost NavigationService::tree() already has (categories
    // + category_translations) - the home page's own categories section
    // reuses the identical cached call, not a second one.
    expect($categoryQueries)->toHaveCount(2);
});

it('shows exactly 3 posts, latest first, and never a draft', function () {
    Post::factory()->count(5)->sequence(
        ['published_at' => now()->subDays(1)],
        ['published_at' => now()->subDays(2)],
        ['published_at' => now()->subDays(3)],
        ['published_at' => now()->subDays(4)],
        ['published_at' => now()->subDays(5)],
    )->create();
    $draft = Post::factory()->create(['status' => PostStatus::Draft, 'published_at' => null]);

    $response = $this->get('/ar');

    $response->assertOk();
    expect(substr_count($response->getContent(), 'data-post-id'))->toBe(3);
    $response->assertDontSee($draft->translate('ar')->title);
});

it('has no N+1 - fixed query count regardless of 8 products per section', function () {
    Product::factory()->count(3)->create(['is_featured' => true]);
    $this->get('/ar');
    DB::flushQueryLog();
    DB::enableQueryLog();
    $this->get('/ar');
    $three = count(DB::getQueryLog());
    DB::disableQueryLog();

    Product::factory()->count(8)->create(['is_featured' => true]);
    // ProductObserver::saved() bumps the "category" VersionedCache tag
    // too (its own documented cross-invalidation - a category's cached
    // product-derived data can go stale from a product-side change alone),
    // so creating these 8 products busts the category cache warmed above.
    // An uncounted priming call re-warms it before the real measurement -
    // same methodology every other N+1 test in this project already uses.
    $this->get('/ar');
    DB::flushQueryLog();
    DB::enableQueryLog();
    $this->get('/ar');
    $eleven = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($three)->toBe($eleven);
});

it('displays the price through money(), correctly formatted', function () {
    $product = Product::factory()->create(['is_featured' => true, 'base_price' => 150050]);

    $response = $this->get('/ar');

    $response->assertOk();
    $response->assertSee(money(150050), false);
});

it('does not break when a product has no image at all', function () {
    Product::factory()->create(['is_featured' => true]);
    // No ProductImage created - primaryImage() is null.

    $this->get('/ar')->assertOk();
});

it('shows the English translation on /en', function () {
    $product = Product::factory()->create(['is_featured' => true]);

    $response = $this->get('/en');

    $response->assertOk();
    $response->assertSee($product->translate('en')->name);
});
