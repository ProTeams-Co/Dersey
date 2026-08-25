<?php

use App\Exceptions\CouponHasUsagesException;
use App\Models\Coupon;
use App\Models\CouponUsage;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('allows deleting a coupon that has no usages', function () {
    actingAdminWithRole();
    $coupon = Coupon::factory()->create();

    expect($coupon->canBeDeleted())->toBeTrue();

    $this->delete(route('admin.coupons.destroy', $coupon->id))->assertRedirect();

    expect(Coupon::find($coupon->id))->toBeNull();
});

it('refuses to delete a coupon that has usages, with a 422, and the row survives', function () {
    actingAdminWithRole();
    $coupon = Coupon::factory()->create();
    CouponUsage::factory()->for($coupon)->create();

    expect($coupon->canBeDeleted())->toBeFalse()
        ->and($coupon->deletionBlockers())->toBe(['errors.coupon_has_usages']);

    $response = $this->deleteJson(route('admin.coupons.destroy', $coupon->id));

    $response->assertStatus(422);
    expect(Coupon::find($coupon->id))->not->toBeNull();
    expect(fn () => $coupon->delete())->toThrow(CouponHasUsagesException::class);
});

it('activates and deactivates a coupon from the list toggle action', function () {
    actingAdminWithRole();
    $coupon = Coupon::factory()->create(['is_active' => true]);

    $this->post(route('admin.coupons.toggle', $coupon->id))->assertRedirect();
    expect($coupon->fresh()->is_active)->toBeFalse();

    $this->post(route('admin.coupons.toggle', $coupon->id))->assertRedirect();
    expect($coupon->fresh()->is_active)->toBeTrue();
});
