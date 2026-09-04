<?php

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('returns 7 values including today, zero for a day with no orders', function () {
    actingAdminWithRole();
    Order::factory()->create(['placed_at' => today(), 'status' => OrderStatus::Delivered, 'grand_total' => 15000]);

    $response = $this->get(route('admin.dashboard'));

    $chart = $response->viewData('salesChart');

    expect($chart['labels'])->toHaveCount(7);
    expect($chart['data'])->toHaveCount(7);
    // Today is the last of the 7 points (oldest -> newest).
    expect($chart['data'][6])->toBe(15000);
    // Every other day had no orders at all - must render as zero, not be
    // skipped/missing from the array.
    expect(array_slice($chart['data'], 0, 6))->toBe([0, 0, 0, 0, 0, 0]);
});

it('excludes cancelled and returned orders from the sales chart, same as revenueToday', function () {
    actingAdminWithRole();
    Order::factory()->create(['placed_at' => today(), 'status' => OrderStatus::Cancelled, 'grand_total' => 90000]);
    Order::factory()->create(['placed_at' => today(), 'status' => OrderStatus::Returned, 'grand_total' => 90000]);
    Order::factory()->create(['placed_at' => today(), 'status' => OrderStatus::Delivered, 'grand_total' => 5000]);

    $response = $this->get(route('admin.dashboard'));
    $chart = $response->viewData('salesChart');

    expect($chart['data'][6])->toBe(5000);
});

it('sums multiple orders placed on the same day', function () {
    actingAdminWithRole();
    Order::factory()->create(['placed_at' => today()->subDays(2), 'status' => OrderStatus::Delivered, 'grand_total' => 10000]);
    Order::factory()->create(['placed_at' => today()->subDays(2), 'status' => OrderStatus::Confirmed, 'grand_total' => 25000]);

    $response = $this->get(route('admin.dashboard'));
    $chart = $response->viewData('salesChart');

    // 2 days ago is index 4 of 7 (today is index 6).
    expect($chart['data'][4])->toBe(35000);
});

it('produces the exact same per-day totals on real MySQL as on the default test suite', function () {
    actingAdminWithRole();

    Order::factory()->create(['placed_at' => today(), 'status' => OrderStatus::Delivered, 'grand_total' => 12345]);
    Order::factory()->create(['placed_at' => today(), 'status' => OrderStatus::Confirmed, 'grand_total' => 6789]);
    Order::factory()->create(['placed_at' => today(), 'status' => OrderStatus::Cancelled, 'grand_total' => 99999]);
    Order::factory()->create(['placed_at' => today()->subDays(3), 'status' => OrderStatus::Delivered, 'grand_total' => 50000]);
    Order::factory()->create(['placed_at' => today()->subDays(6), 'status' => OrderStatus::Returned, 'grand_total' => 77777]);

    $response = $this->get(route('admin.dashboard'));
    $chart = $response->viewData('salesChart');

    expect($chart['data'])->toHaveCount(7);
    expect($chart['data'][0])->toBe(0); // 6 days ago - only a Returned order, excluded
    expect($chart['data'][3])->toBe(50000); // 3 days ago
    expect($chart['data'][6])->toBe(12345 + 6789); // today, Cancelled excluded
})->group('mysql-critical');
