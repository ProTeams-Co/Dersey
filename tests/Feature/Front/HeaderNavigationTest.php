<?php

use App\Models\Category;
use App\Services\Catalog\NavigationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('renders real categories from the database in the header, not the old placeholder', function () {
    Category::factory()->create(['sort' => 0])
        ->translations()->where('locale', 'ar')->update(['name' => 'فساتين اختبار']);

    $response = $this->get('/ar');

    $response->assertOk();
    $response->assertSee('فساتين اختبار');
    // The Batch 1.5 placeholder categories must be gone entirely.
    $response->assertDontSee('بلوزات كاجوال');
});

it('renders the same real categories in the mobile nav accordion as the header', function () {
    Category::factory()->create(['sort' => 0])
        ->translations()->where('locale', 'ar')->update(['name' => 'تصنيف الموبايل']);

    $response = $this->get('/ar');

    $response->assertOk();
    // #mobile-nav-drawer is the mobile-nav.blade.php component's own root
    // element - asserting the category name appears inside that specific
    // markup, not just anywhere on the page (already covered by the
    // header test), proves mobile-nav itself renders it too.
    $response->assertSeeInOrder(['id="mobile-nav-drawer"', 'data-accordion-trigger', 'تصنيف الموبايل'], false);
});

it('does not show an inactive category in the header', function () {
    Category::factory()->create(['is_active' => false])
        ->translations()->where('locale', 'ar')->update(['name' => 'تصنيف معطّل']);

    $response = $this->get('/ar');

    $response->assertOk();
    $response->assertDontSee('تصنيف معطّل');
});

it('does not show a category with show_in_menu false in the header', function () {
    Category::factory()->create(['show_in_menu' => false])
        ->translations()->where('locale', 'ar')->update(['name' => 'مخفي من المينيو']);

    $response = $this->get('/ar');

    $response->assertOk();
    $response->assertDontSee('مخفي من المينيو');
});

it('preserves a full 3-level tree through NavigationService, not just 2', function () {
    $root = Category::factory()->create();
    $branch = Category::factory()->child($root)->create();
    Category::factory()->child($branch)->create();
    Category::factory()->child($branch)->create();

    $tree = app(NavigationService::class)->tree('ar');

    $fetchedRoot = $tree->firstWhere('id', $root->id);
    $fetchedBranch = $fetchedRoot->children->firstWhere('id', $branch->id);

    expect($fetchedBranch->children)->toHaveCount(2);
});

it('truncates to 8 roots, silently, not an error', function () {
    Category::factory()->count(10)->create();

    $response = $this->get('/ar');

    $response->assertOk();
    $tree = app(NavigationService::class)->tree('ar');
    expect($tree)->toHaveCount(8);
});

it('truncates to 10 children per root, silently, not an error', function () {
    $root = Category::factory()->create();
    Category::factory()->count(12)->child($root)->create();

    $tree = app(NavigationService::class)->tree('ar');

    expect($tree->first()->children)->toHaveCount(10);
});

it('fetches the category tree only once per request, not once per header/footer/mobile-nav', function () {
    Category::factory()->count(3)->create();

    DB::flushQueryLog();
    DB::enableQueryLog();
    $this->get('/ar');
    $log = collect(DB::getQueryLog())->filter(
        fn ($q) => str_contains($q['query'], 'categories') || str_contains($q['query'], 'category_translations')
    );
    DB::disableQueryLog();

    // A single tree fetch is inherently 2 queries (categories + the
    // category_translations eager-load) - the same cost the existing
    // admin category tree screen already has. What matters here is that
    // it's 2, not 6 (2 x the 3 components that all need $categories) -
    // NavigationService's Cache::flexible() is what collapses the other
    // 2 firings (footer, mobile-nav) down to a cache hit.
    expect($log)->toHaveCount(2);
});

it('serves the second request entirely from cache - zero category queries', function () {
    Category::factory()->count(3)->create();

    $this->get('/ar');

    DB::flushQueryLog();
    DB::enableQueryLog();
    $this->get('/ar');
    $log = collect(DB::getQueryLog())->filter(
        fn ($q) => str_contains($q['query'], 'categories') || str_contains($q['query'], 'category_translations')
    );
    DB::disableQueryLog();

    expect($log)->toHaveCount(0);
});

it('invalidates the navigation cache when a category is saved', function () {
    $category = Category::factory()->create();
    $category->translations()->where('locale', 'ar')->update(['name' => 'اسم قديم']);

    $this->get('/ar')->assertSee('اسم قديم');

    $category->translations()->where('locale', 'ar')->update(['name' => 'اسم جديد']);
    $category->touch(); // CategoryObserver::saved() bumps the cache tag

    $response = $this->get('/ar');
    $response->assertSee('اسم جديد');
    $response->assertDontSee('اسم قديم');
});

it('does not break when a category has no image or icon - both are null by design here', function () {
    $category = Category::factory()->create(['image' => null, 'icon' => null]);

    expect($category->image)->toBeNull();
    expect($category->icon)->toBeNull();

    $this->get('/ar')->assertOk();
});
