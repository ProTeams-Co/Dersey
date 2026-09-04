<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('ignores first_order_only sent in a coupon request - CouponsController::rules() has no rule for it', function () {
    actingAdminWithRole();

    $this->post(route('admin.coupons.store'), [
        'code' => 'FIRSTORDER',
        'type' => 'percent',
        'value' => '10',
        'expires_at' => now()->addMonth()->format('Y-m-d\TH:i'),
        'first_order_only' => '1',
    ])->assertRedirect();

    $stored = DB::table('coupons')->where('code', 'FIRSTORDER')->first();
    expect((bool) $stored->first_order_only)->toBeFalse();
});
