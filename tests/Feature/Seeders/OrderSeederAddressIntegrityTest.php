<?php

use App\Models\Governorate;
use App\Models\ProductVariant;
use App\Models\User;
use Database\Seeders\GovernorateSeeder;
use Database\Seeders\OrderSeeder;
use Database\Seeders\ShippingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Batch 4.1 - proves the OrderSeeder fix directly: seeding orders must
 * never create a new Governorate/City row (the bug found in the Phase 3
 * closeout review - Address::factory()->create() without governorate_id/
 * city_id overrides cascades into City::factory()->create(), which
 * cascades into a brand new fake Governorate every single call).
 */
it('does not create extra governorates when seeding orders - the real 27 stay the real 27', function () {
    $this->seed(GovernorateSeeder::class);
    $this->seed(ShippingSeeder::class); // real 4 zones, assigns shipping_zone_id to all 27
    expect(Governorate::count())->toBe(27);
    expect(Governorate::whereNull('shipping_zone_id')->count())->toBe(0);

    User::factory()->count(3)->create();
    ProductVariant::factory()->count(3)->create();

    $this->seed(OrderSeeder::class);

    expect(Governorate::count())->toBe(27);
    expect(Governorate::whereNull('shipping_zone_id')->count())->toBe(0);
});
