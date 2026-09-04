<?php

use App\Enums\AdminStatus;
use App\Models\Admin;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\Review;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Batch 3.6-B decision 1 - not a role, an exact permission subset: none of
 * the seeded roles map to "exactly one of orders.view/inventory.view/
 * reviews.view" (manager has all three together, support has only
 * orders.view). Inlined per test rather than a shared tests/Pest.php
 * helper - avoids touching that shared file for what only these dashboard
 * tests need.
 */
function dashboardAdminWithOnly(string ...$permissions): Admin
{
    test()->seed(RolePermissionSeeder::class);
    $admin = Admin::factory()->create(['status' => AdminStatus::Active]);
    $admin->givePermissionTo($permissions);
    test()->actingAs($admin, 'admin');

    return $admin;
}

it('renders the dashboard for an active admin with no permissions at all', function () {
    dashboardAdminWithOnly();

    $this->get(route('admin.dashboard'))->assertOk();
});

it('hides revenue, orders count, recent orders and the sales chart from an admin without orders.view', function () {
    dashboardAdminWithOnly('inventory.view', 'reviews.view');
    Order::factory()->create(['grand_total' => 99999]);

    $response = $this->get(route('admin.dashboard'));

    $response->assertOk();
    $response->assertDontSee('admin-sales-chart', false);
    $response->assertDontSee(__('admin.dashboard.stat_revenue_today'));
    $response->assertDontSee(__('admin.dashboard.stat_orders_today'));
    $response->assertDontSee(__('admin.dashboard.recent_orders'));
});

it('hides the low stock card from an admin without inventory.view', function () {
    dashboardAdminWithOnly('orders.view', 'reviews.view');
    ProductVariant::factory()->lowStock()->create();

    $response = $this->get(route('admin.dashboard'));

    $response->assertOk();
    $response->assertDontSee(__('admin.dashboard.stat_low_stock'));
    $response->assertDontSee(__('admin.dashboard.low_stock_alerts'));
});

it('hides the pending reviews card from an admin without reviews.view', function () {
    dashboardAdminWithOnly('orders.view', 'inventory.view');
    Review::factory()->pending()->create();

    $response = $this->get(route('admin.dashboard'));

    $response->assertOk();
    $response->assertDontSee(__('admin.dashboard.stat_pending_reviews'));
});

it('shows every card to an admin with all three permissions', function () {
    dashboardAdminWithOnly('orders.view', 'inventory.view', 'reviews.view');
    Order::factory()->create();
    ProductVariant::factory()->lowStock()->create();
    Review::factory()->pending()->create();

    $response = $this->get(route('admin.dashboard'));

    $response->assertOk();
    $response->assertSee(__('admin.dashboard.stat_orders_today'));
    $response->assertSee(__('admin.dashboard.stat_revenue_today'));
    $response->assertSee(__('admin.dashboard.stat_low_stock'));
    $response->assertSee(__('admin.dashboard.stat_pending_reviews'));
    $response->assertSee('admin-sales-chart', false);
});
