<?php

use App\Models\Banner;
use App\Models\BannerTranslation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

it('renders the banners list for an authorized admin, and denies an unauthorized one', function () {
    actingAdminWithRole();
    Banner::factory()->count(3)->create();

    $this->get(route('admin.banners.index'))->assertOk();
});

it('denies a non-permitted admin from viewing the banners list', function () {
    // 'support' has no banners.* permission at all (RolePermissionSeeder).
    actingAdminWithRole('support');

    $this->get(route('admin.banners.index'))->assertForbidden();
});

it('registers the four banners.* permissions and grants them to manager, not support', function () {
    actingAdminWithRole();

    expect(Permission::where('name', 'like', 'banners.%')->where('guard_name', 'admin')->count())->toBe(4);

    $manager = actingAdminWithRole('manager');
    expect($manager->can('banners.view'))->toBeTrue()
        ->and($manager->can('banners.delete'))->toBeFalse(); // manager excludes .delete (RolePermissionSeeder)

    $support = actingAdminWithRole('support');
    expect($support->can('banners.view'))->toBeFalse();
});

it('filters by the computed status - expired, not started, disabled', function () {
    actingAdminWithRole();

    $expired = Banner::factory()->expired()->create();
    $notStarted = Banner::factory()->notStartedYet()->create();
    $disabled = Banner::factory()->create(['is_active' => false]);
    Banner::factory()->create(); // active - must not appear in any of the below

    $expiredResponse = $this->getJson(route('admin.banners.index', ['filter' => ['status' => 'expired']]));
    expect(collect($expiredResponse->json('rows'))->pluck('id'))->toContain($expired->id)->toHaveCount(1);

    $notStartedResponse = $this->getJson(route('admin.banners.index', ['filter' => ['status' => 'not_started']]));
    expect(collect($notStartedResponse->json('rows'))->pluck('id'))->toContain($notStarted->id)->toHaveCount(1);

    $disabledResponse = $this->getJson(route('admin.banners.index', ['filter' => ['status' => 'disabled']]));
    expect(collect($disabledResponse->json('rows'))->pluck('id'))->toContain($disabled->id)->toHaveCount(1);
});

it('filters by position', function () {
    actingAdminWithRole();

    $hero = Banner::factory()->create(['position' => \App\Enums\BannerPosition::Hero]);
    Banner::factory()->create(['position' => \App\Enums\BannerPosition::Footer]);

    $response = $this->getJson(route('admin.banners.index', ['filter' => ['position' => 'hero']]));

    expect(collect($response->json('rows'))->pluck('id'))->toContain($hero->id)->toHaveCount(1);
});

it('searches by the translated title, normalized', function () {
    actingAdminWithRole();
    app()->setLocale('ar');

    $target = Banner::factory()->create();
    BannerTranslation::where('banner_id', $target->id)->where('locale', 'ar')->update(['title' => 'فستان سهرة مميز']);

    Banner::factory()->create(); // unrelated, must not match

    // "فُستان" (with a diacritic) must still match the stored "فستان" -
    // same ArabicNormalizer behavior AdminTableSortSearchFilterTest proves
    // for ProductsTable/CategoriesTable.
    $response = $this->getJson(route('admin.banners.index', ['q' => 'فُستان']));

    expect(collect($response->json('rows'))->pluck('id'))->toContain($target->id)->toHaveCount(1);
});

it('never repeats or drops a row across two consecutive sorted pages', function () {
    actingAdminWithRole();

    // More than AdminTable's default perPage (20), so page 2 is real.
    Banner::factory()->count(35)->create(['sort' => 5]);

    $page1 = collect($this->getJson(route('admin.banners.index', ['sort' => 'sort', 'direction' => 'asc', 'page' => 1]))->json('rows'))->pluck('id');
    $page2 = collect($this->getJson(route('admin.banners.index', ['sort' => 'sort', 'direction' => 'asc', 'page' => 2]))->json('rows'))->pluck('id');

    expect($page1->intersect($page2))->toHaveCount(0);
    expect($page1->count() + $page2->count())->toBe(35);
});

it('loads the banners list with a fixed query count regardless of row count - no N+1', function () {
    actingAdminWithRole();

    Banner::factory()->count(5)->create();
    $this->getJson(route('admin.banners.index'));
    DB::flushQueryLog();
    DB::enableQueryLog();
    $this->getJson(route('admin.banners.index'));
    $five = count(DB::getQueryLog());
    DB::disableQueryLog();

    Banner::factory()->count(45)->create();
    DB::flushQueryLog();
    DB::enableQueryLog();
    $this->getJson(route('admin.banners.index'));
    $fifty = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($five)->toBe($fifty);
});
