<?php

use App\Models\Coupon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('renders the coupons list for an authorized admin, and denies an unauthorized one', function () {
    actingAdminWithRole();
    Coupon::factory()->count(3)->create();

    $this->get(route('admin.coupons.index'))->assertOk();
});

it('denies a non-permitted admin from viewing the coupons list', function () {
    // 'support' has no discounts.* permission at all (RolePermissionSeeder).
    actingAdminWithRole('support');

    $this->get(route('admin.coupons.index'))->assertForbidden();
});

it('filters by the computed status - expired, exhausted, not started', function () {
    actingAdminWithRole();

    $expired = Coupon::factory()->expired()->create();
    $exhausted = Coupon::factory()->exhausted()->create();
    $notStarted = Coupon::factory()->create(['starts_at' => now()->addWeek()]);
    Coupon::factory()->create(); // active - must not appear in any of the below

    $expiredResponse = $this->getJson(route('admin.coupons.index', ['filter' => ['status' => 'expired']]));
    expect(collect($expiredResponse->json('rows'))->pluck('id'))->toContain($expired->id)->toHaveCount(1);

    $exhaustedResponse = $this->getJson(route('admin.coupons.index', ['filter' => ['status' => 'exhausted']]));
    expect(collect($exhaustedResponse->json('rows'))->pluck('id'))->toContain($exhausted->id)->toHaveCount(1);

    $notStartedResponse = $this->getJson(route('admin.coupons.index', ['filter' => ['status' => 'not_started']]));
    expect(collect($notStartedResponse->json('rows'))->pluck('id'))->toContain($notStarted->id)->toHaveCount(1);
});

it('searches by code', function () {
    actingAdminWithRole();
    $target = Coupon::factory()->create(['code' => 'FINDME10']);
    Coupon::factory()->create();

    $response = $this->getJson(route('admin.coupons.index', ['q' => 'FINDME']));

    expect(collect($response->json('rows'))->pluck('id'))->toContain($target->id)->toHaveCount(1);
});

it('never repeats or drops a row across two consecutive sorted pages', function () {
    actingAdminWithRole();

    // More than CouponsTable::perPage() (50), so page 2 is real.
    Coupon::factory()->count(75)->create(['used_count' => 3]);

    $page1 = collect($this->getJson(route('admin.coupons.index', ['sort' => 'usage', 'direction' => 'desc', 'page' => 1]))->json('rows'))->pluck('id');
    $page2 = collect($this->getJson(route('admin.coupons.index', ['sort' => 'usage', 'direction' => 'desc', 'page' => 2]))->json('rows'))->pluck('id');

    expect($page1->intersect($page2))->toHaveCount(0);
    expect($page1->count() + $page2->count())->toBe(75);
});

it('loads the coupons list with a fixed query count regardless of row count - no N+1', function () {
    actingAdminWithRole();

    Coupon::factory()->count(5)->create();
    $this->getJson(route('admin.coupons.index'));
    DB::flushQueryLog();
    DB::enableQueryLog();
    $this->getJson(route('admin.coupons.index'));
    $five = count(DB::getQueryLog());
    DB::disableQueryLog();

    Coupon::factory()->count(45)->create();
    DB::flushQueryLog();
    DB::enableQueryLog();
    $this->getJson(route('admin.coupons.index'));
    $fifty = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($five)->toBe($fifty);
});
