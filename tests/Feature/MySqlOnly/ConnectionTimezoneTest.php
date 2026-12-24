<?php

use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('pins the session timezone instead of inheriting the server\'s', function () {
    expect(DB::selectOne('select @@session.time_zone as tz')->tz)->toBe('+02:00');
})->group('mysql-critical');

it('agrees with PHP on which day an order belongs to, in winter and summer', function (string $placedAt) {
    expect(config('app.timezone'))->toBe('Africa/Cairo');
    $this->travelTo($placedAt);

    $order = Order::factory()->create(['placed_at' => now()]);

    expect(Order::query()->whereDate('placed_at', today())->count())->toBe(1)
        ->and($order->fresh()->placed_at->format('Y-m-d H:i:s'))->toBe($placedAt);
})->with([
    'winter, just after midnight' => '2026-12-24 00:30:00',
    'summer, just after midnight' => '2026-07-01 00:30:00',
    'summer, just before midnight' => '2026-07-01 23:30:00',
])->group('mysql-critical');
