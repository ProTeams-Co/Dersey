<?php

use App\Enums\OrderStatus;
use App\Enums\ReviewStatus;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\Review;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('ordersToday counts only orders placed today', function () {
    actingAdminWithRole();
    Order::factory()->create(['placed_at' => today()]);
    Order::factory()->create(['placed_at' => today()->subDay()]);
    Order::factory()->create(['placed_at' => today()->subDays(3)]);

    $response = $this->get(route('admin.dashboard'));

    $response->assertViewHas('ordersToday', 1);
});

it('revenueToday excludes cancelled and returned orders, same as the sales chart', function () {
    actingAdminWithRole();
    Order::factory()->create(['placed_at' => today(), 'status' => OrderStatus::Delivered, 'grand_total' => 10000]);
    Order::factory()->create(['placed_at' => today(), 'status' => OrderStatus::Cancelled, 'grand_total' => 50000]);
    Order::factory()->create(['placed_at' => today(), 'status' => OrderStatus::Returned, 'grand_total' => 70000]);

    $response = $this->get(route('admin.dashboard'));

    $response->assertOk();
    $response->assertSee(money(10000));
    $response->assertDontSee(money(60000));
    $response->assertDontSee(money(130000));
});

it('lowStockCount only counts variants at or under their own threshold', function () {
    actingAdminWithRole();
    ProductVariant::factory()->count(2)->lowStock()->create();
    ProductVariant::factory()->count(3)->create();

    $response = $this->get(route('admin.dashboard'));

    expect($response->status())->toBe(200);
    $response->assertViewHas('lowStockCount', 2);
});

it('pendingReviewsCount counts only pending reviews', function () {
    actingAdminWithRole();
    Review::factory()->pending()->count(2)->create();
    Review::factory()->approved()->create();
    Review::factory()->create(['status' => ReviewStatus::Rejected]);

    $response = $this->get(route('admin.dashboard'));

    $response->assertViewHas('pendingReviewsCount', 2);
});

it('loads the dashboard with a fixed query count regardless of order count - no N+1', function () {
    actingAdminWithRole();

    Order::factory()->count(5)->create();
    $this->get(route('admin.dashboard'));
    DB::flushQueryLog();
    DB::enableQueryLog();
    $this->get(route('admin.dashboard'));
    $five = count(DB::getQueryLog());
    DB::disableQueryLog();

    Order::factory()->count(45)->create();
    DB::flushQueryLog();
    DB::enableQueryLog();
    $this->get(route('admin.dashboard'));
    $fifty = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($five)->toBe($fifty);
});

it('never caches anything touching stock_quantity - CLAUDE.md §4', function () {
    $source = file_get_contents(app_path('Http/Controllers/Admin/DashboardController.php'));

    expect($source)->not->toContain('Cache::');
});
