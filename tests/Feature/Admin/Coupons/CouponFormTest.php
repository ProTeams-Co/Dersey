<?php

use App\Models\Category;
use App\Models\Coupon;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('creates a fixed coupon from a decimal string and stores value in piasters', function () {
    actingAdminWithRole();

    $this->post(route('admin.coupons.store'), [
        'code' => 'FIXED10',
        'type' => 'fixed',
        'value' => '150.50',
        'expires_at' => now()->addMonth()->format('Y-m-d\TH:i'),
    ])->assertRedirect();

    $raw = DB::table('coupons')->where('code', 'FIXED10')->value('value');
    expect($raw)->toBe(15050);
});

it('creates a percent coupon and stores the raw 0-100 value, not piasters', function () {
    actingAdminWithRole();

    $this->post(route('admin.coupons.store'), [
        'code' => 'PERCENT20',
        'type' => 'percent',
        'value' => '20',
    ])->assertRedirect();

    $raw = DB::table('coupons')->where('code', 'PERCENT20')->value('value');
    expect($raw)->toBe(20)->not->toBe(2000);
});

it('rejects a percent value above 100 with a 422', function () {
    actingAdminWithRole();

    $response = $this->post(route('admin.coupons.store'), [
        'code' => 'TOOBIG',
        'type' => 'percent',
        'value' => '101',
    ], ['Accept' => 'application/json']);

    $response->assertStatus(422)->assertJsonValidationErrors('value');
    expect(Coupon::where('code', 'TOOBIG')->exists())->toBeFalse();
});

it('rejects a percent value of 0 with a 422', function () {
    actingAdminWithRole();

    $response = $this->post(route('admin.coupons.store'), [
        'code' => 'ZEROPCT',
        'type' => 'percent',
        'value' => '0',
    ], ['Accept' => 'application/json']);

    $response->assertStatus(422)->assertJsonValidationErrors('value');
});

it('stores value as 0 for free_shipping regardless of what was submitted, and the field is ignored', function () {
    actingAdminWithRole();

    $this->post(route('admin.coupons.store'), [
        'code' => 'FREESHIP20',
        'type' => 'free_shipping',
        'value' => '999', // should be ignored/overridden
    ])->assertRedirect();

    $raw = DB::table('coupons')->where('code', 'FREESHIP20')->value('value');
    expect($raw)->toBe(0);
});

it('normalizes the code - trims whitespace and uppercases it', function () {
    actingAdminWithRole();

    $this->post(route('admin.coupons.store'), [
        'code' => '  save50  ',
        'type' => 'percent',
        'value' => '10',
    ])->assertRedirect();

    expect(Coupon::where('code', 'SAVE50')->exists())->toBeTrue();
});

it('rejects a duplicate code after normalization with a 422', function () {
    actingAdminWithRole();
    Coupon::factory()->create(['code' => 'DUPLICATE']);

    $response = $this->postJson(route('admin.coupons.store'), [
        'code' => ' duplicate ',
        'type' => 'percent',
        'value' => '10',
    ]);

    $response->assertStatus(422)->assertJsonValidationErrors('code');
    expect(Coupon::where('code', 'DUPLICATE')->count())->toBe(1);
});

it('rejects expires_at before starts_at with a 422', function () {
    actingAdminWithRole();

    $response = $this->postJson(route('admin.coupons.store'), [
        'code' => 'BADDATES',
        'type' => 'percent',
        'value' => '10',
        'starts_at' => now()->addWeek()->format('Y-m-d\TH:i'),
        'expires_at' => now()->format('Y-m-d\TH:i'),
    ]);

    $response->assertStatus(422)->assertJsonValidationErrors('expires_at');
});

it('stores empty min_order_amount/max_discount_amount as null, not a coerced zero', function () {
    actingAdminWithRole();

    $this->post(route('admin.coupons.store'), [
        'code' => 'EMPTYAMOUNTS',
        'type' => 'percent',
        'value' => '10',
        'min_order_amount' => '',
        'max_discount_amount' => '',
    ])->assertRedirect();

    $raw = DB::table('coupons')->where('code', 'EMPTYAMOUNTS')->first();

    expect($raw->min_order_amount)->toBeNull();
    expect($raw->max_discount_amount)->toBeNull();
});

/**
 * Batch 3.5-A-fix Task 1 - the `after:starts_at` rule on expires_at only
 * ever compares against a starts_at that actually has a value; an absent/
 * empty starts_at is not itself a validation failure (a coupon valid from
 * "always" up to a fixed expires_at is a legitimate shape), so the request
 * must succeed here, not 422.
 */
it('accepts expires_at when starts_at is empty - after: has nothing to compare against', function () {
    actingAdminWithRole();

    $response = $this->postJson(route('admin.coupons.store'), [
        'code' => 'NOSTARTDATE',
        'type' => 'percent',
        'value' => '10',
        'starts_at' => '',
        'expires_at' => now()->addWeek()->format('Y-m-d\TH:i'),
    ]);

    // AdminController::respond()'s JSON branch (wantsJson()) returns a
    // plain 200 {message, redirect} body, not 201 - matches every other
    // AdminController-based store() in this project (never asserted
    // Created()/201 anywhere else either).
    $response->assertOk();
    expect(DB::table('coupons')->where('code', 'NOSTARTDATE')->exists())->toBeTrue();
});

it('syncs category and product restrictions - adding and removing', function () {
    actingAdminWithRole();
    $categoryA = Category::factory()->create();
    $categoryB = Category::factory()->create();
    $product = Product::factory()->create();

    $coupon = Coupon::factory()->create();
    $coupon->categories()->sync([$categoryA->id]);

    $this->put(route('admin.coupons.update', $coupon->id), [
        'code' => $coupon->code,
        'type' => $coupon->type->value,
        'value' => (string) $coupon->value,
        'category_ids' => [$categoryB->id],
        'product_ids' => [$product->id],
    ])->assertRedirect();

    expect($coupon->categories()->pluck('categories.id')->all())->toBe([$categoryB->id])
        ->and($coupon->products()->pluck('products.id')->all())->toBe([$product->id]);
});

it('saves the admin edit page and its per-item and total query counts stay fixed regardless of usage count', function () {
    actingAdminWithRole();

    // Both sides get a NON-ZERO usage count - an empty relation skips its
    // eager-load query entirely (Eloquent's own optimization: nothing to
    // fetch), so comparing 0 usages against 20 would undercount the "few"
    // side and hide a real N+1 (caught empirically: 7 vs 10 queries before
    // this fix, not the fluke pass a 0-vs-20 comparison would have given).
    $few = Coupon::factory()->create();
    for ($i = 0; $i < 2; $i++) {
        \App\Models\CouponUsage::factory()->for($few)->create();
    }

    $this->get(route('admin.coupons.edit', $few->id));
    DB::flushQueryLog();
    DB::enableQueryLog();
    $this->get(route('admin.coupons.edit', $few->id));
    $withFewUsages = count(DB::getQueryLog());
    DB::disableQueryLog();

    $many = Coupon::factory()->create();
    for ($i = 0; $i < 20; $i++) {
        \App\Models\CouponUsage::factory()->for($many)->create();
    }

    DB::flushQueryLog();
    DB::enableQueryLog();
    $this->get(route('admin.coupons.edit', $many->id));
    $withManyUsages = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($withFewUsages)->toBe($withManyUsages);
});
