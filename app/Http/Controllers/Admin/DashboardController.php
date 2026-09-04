<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\ReviewStatus;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Support\Money;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Dashboard itself carries no permission (it's the post-login landing page,
 * Batch 3.6-B decision 1 - a granular gate here would 403 an admin the
 * instant they log in). Each card instead respects the permission of the
 * resource it summarizes, checked here in the controller - not just hidden
 * in the view - so an admin without a given permission never triggers that
 * card's query at all, the same "don't run what you can't show" reasoning
 * AdminTable/Menu::visible() already apply elsewhere in the panel.
 *
 * Nothing here is cached: a dashboard is looked at rarely enough, and needs
 * to be fresh enough, that CLAUDE.md's versioned-cache machinery would be
 * overkill for it - explicitly including the sales chart (consistency with
 * revenueToday() matters more than saving one query, Batch 3.6-B).
 */
class DashboardController
{
    public function __invoke(): View
    {
        $admin = Auth::guard('admin')->user();

        $canViewOrders = $admin->can('orders.view');
        $canViewInventory = $admin->can('inventory.view');
        $canViewReviews = $admin->can('reviews.view');

        return view('admin.dashboard', [
            'canViewOrders' => $canViewOrders,
            'canViewInventory' => $canViewInventory,
            'canViewReviews' => $canViewReviews,
            'ordersToday' => $canViewOrders ? $this->ordersToday() : null,
            'revenueToday' => $canViewOrders ? $this->revenueToday() : null,
            'recentOrders' => $canViewOrders ? $this->recentOrders() : null,
            'salesChart' => $canViewOrders ? $this->salesChart() : null,
            'lowStockCount' => $canViewInventory ? $this->lowStockCount() : null,
            'lowStockVariants' => $canViewInventory ? $this->lowStockVariants() : null,
            'pendingReviewsCount' => $canViewReviews ? $this->pendingReviewsCount() : null,
        ]);
    }

    private function ordersToday(): int
    {
        return Order::query()->whereDate('placed_at', today())->count();
    }

    private function revenueToday(): Money
    {
        $minor = (int) Order::query()
            ->whereDate('placed_at', today())
            ->whereNotIn('status', [OrderStatus::Cancelled, OrderStatus::Returned])
            ->sum('grand_total');

        return Money::fromMinor($minor);
    }

    private function lowStockCount(): int
    {
        return ProductVariant::query()->whereColumn('stock_quantity', '<=', 'low_stock_threshold')->count();
    }

    private function pendingReviewsCount(): int
    {
        return Review::query()->where('status', ReviewStatus::Pending)->count();
    }

    private function recentOrders()
    {
        return Order::query()->latest('placed_at')->limit(5)->get(['id', 'order_number', 'status', 'grand_total', 'placed_at']);
    }

    private function lowStockVariants()
    {
        return ProductVariant::query()
            ->whereColumn('stock_quantity', '<=', 'low_stock_threshold')
            ->with(['product' => fn ($query) => $query->withCurrentTranslation()])
            ->orderBy('stock_quantity')
            ->limit(5)
            ->get();
    }

    /**
     * Last 7 calendar days including today, one row per day even when a
     * day had zero orders. Same exclusion as revenueToday() (Cancelled/
     * Returned never counted as revenue) and the same app-timezone
     * "today" (config('app.timezone') = Africa/Cairo) both use already -
     * no new timezone assumption introduced here beyond what ordersToday()/
     * revenueToday() already carried.
     *
     * Single query: SUM(grand_total) grouped by DATE(placed_at). DATE() is
     * a real function on both engines this project runs on - MySQL has it
     * natively, and SQLite ships its own built-in `date()` function under
     * the same name (SQL function names are resolved case-insensitively
     * for ASCII on both engines), so no per-driver branching is needed.
     * Verified for real on MySQL (not assumed from SQLite passing) by this
     * batch's mysql-critical test - CLAUDE.md §18 requires that for any
     * raw SQL/GROUP BY, and this is the project's first GROUP BY.
     *
     * The missing-day fill (a day with zero orders never appears in the
     * grouped result at all) happens here in PHP, against the same 7-day
     * range already fetched - not as extra queries.
     *
     * @return array{labels: list<string>, data: list<int>}
     */
    private function salesChart(): array
    {
        $start = today()->subDays(6);

        $totalsByDay = Order::query()
            ->whereDate('placed_at', '>=', $start)
            ->whereDate('placed_at', '<=', today())
            ->whereNotIn('status', [OrderStatus::Cancelled, OrderStatus::Returned])
            ->selectRaw('DATE(placed_at) as day, SUM(grand_total) as total')
            ->groupBy(DB::raw('DATE(placed_at)'))
            ->pluck('total', 'day');

        $labels = [];
        $data = [];

        for ($daysAgo = 6; $daysAgo >= 0; $daysAgo--) {
            $date = today()->subDays($daysAgo);
            $labels[] = $date->translatedFormat('D');
            $data[] = (int) ($totalsByDay[$date->toDateString()] ?? 0);
        }

        return ['labels' => $labels, 'data' => $data];
    }
}
