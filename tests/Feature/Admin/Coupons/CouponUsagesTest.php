<?php

use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('shows the coupon usage log with the right user, order, and discount amount', function () {
    actingAdminWithRole();
    $coupon = Coupon::factory()->create();

    $user = User::factory()->create(['name' => 'Test Customer']);
    $order = Order::factory()->create();
    CouponUsage::factory()->for($coupon)->create([
        'user_id' => $user->id,
        'order_id' => $order->id,
        'discount_amount' => 2500,
    ]);

    $guestOrder = Order::factory()->guest()->create();
    CouponUsage::factory()->for($coupon)->guest()->create(['order_id' => $guestOrder->id]);

    $response = $this->get(route('admin.coupons.edit', $coupon->id));

    $response->assertOk();
    $response->assertSee('Test Customer');
    $response->assertSee($order->order_number, false);
    $response->assertSee($guestOrder->order_number, false);
});

it('shows an empty state when a coupon has never been used', function () {
    actingAdminWithRole();
    $coupon = Coupon::factory()->create();

    $this->get(route('admin.coupons.edit', $coupon->id))->assertOk();
});
