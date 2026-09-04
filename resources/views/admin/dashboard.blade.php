@extends('layouts.admin')

@section('content')
    <x-admin.page :title="__('admin.dashboard.title')">
        @if (! $canViewOrders && ! $canViewInventory && ! $canViewReviews)
            <x-admin.empty
                :title="__('admin.dashboard.no_access_title')"
                :description="__('admin.dashboard.no_access_description')"
            />
        @else
            @if ($canViewOrders || $canViewInventory || $canViewReviews)
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    @if ($canViewOrders)
                        <x-admin.stat-card :label="__('admin.dashboard.stat_orders_today')" :value="$ordersToday" icon="shopping-cart" />
                        <x-admin.stat-card :label="__('admin.dashboard.stat_revenue_today')" :value="money($revenueToday)" icon="percent" />
                    @endif

                    @if ($canViewInventory)
                        <x-admin.stat-card :label="__('admin.dashboard.stat_low_stock')" :value="$lowStockCount" icon="alert-triangle" :trend-up="false" />
                    @endif

                    @if ($canViewReviews)
                        <x-admin.stat-card :label="__('admin.dashboard.stat_pending_reviews')" :value="$pendingReviewsCount" icon="inbox" />
                    @endif
                </div>
            @endif

            @if ($canViewOrders || $canViewInventory)
                <div class="mt-6 grid grid-cols-1 gap-4 lg:grid-cols-3">
                    @if ($canViewOrders)
                        <x-admin.card class="lg:col-span-2">
                            <x-slot:header>
                                <h2 class="text-sm font-semibold text-ink">{{ __('admin.dashboard.sales_chart_title') }}</h2>
                            </x-slot:header>

                            <canvas
                                id="admin-sales-chart"
                                data-chart-labels="{{ json_encode($salesChart['labels']) }}"
                                data-chart-values="{{ json_encode($salesChart['data']) }}"
                                data-chart-money-labels="{{ json_encode(array_map(fn (int $minor) => money($minor), $salesChart['data'])) }}"
                                height="220"
                            ></canvas>
                        </x-admin.card>
                    @endif

                    @if ($canViewInventory)
                        <x-admin.card>
                            <x-slot:header>
                                <h2 class="text-sm font-semibold text-ink">{{ __('admin.dashboard.low_stock_alerts') }}</h2>
                            </x-slot:header>

                            @if ($lowStockVariants->isEmpty())
                                <p class="py-6 text-center text-sm text-muted">{{ __('admin.dashboard.no_low_stock') }}</p>
                            @else
                                <ul class="divide-y divide-line">
                                    @foreach ($lowStockVariants as $variant)
                                        <li class="flex items-center justify-between py-2.5 text-sm">
                                            <span class="truncate text-ink">{{ $variant->product?->name }}</span>
                                            <span class="shrink-0 rounded-full bg-danger/10 px-2 py-0.5 text-xs font-medium text-danger">
                                                {{ $variant->stock_quantity }}
                                            </span>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </x-admin.card>
                    @endif
                </div>
            @endif

            @if ($canViewOrders)
                <x-admin.card class="mt-6">
                    <x-slot:header>
                        <h2 class="text-sm font-semibold text-ink">{{ __('admin.dashboard.recent_orders') }}</h2>
                    </x-slot:header>

                    @if ($recentOrders->isEmpty())
                        <p class="py-6 text-center text-sm text-muted">{{ __('admin.dashboard.no_recent_orders') }}</p>
                    @else
                        <ul class="divide-y divide-line">
                            @foreach ($recentOrders as $order)
                                <li class="flex items-center justify-between py-2.5 text-sm">
                                    <span class="font-medium text-ink" dir="ltr">{{ $order->order_number }}</span>
                                    <span class="text-muted">{{ money($order->grand_total) }}</span>
                                    <span class="text-xs text-muted">{{ $order->placed_at?->diffForHumans() }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-admin.card>
            @endif
        @endif
    </x-admin.page>
@endsection
