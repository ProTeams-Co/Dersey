<?php

use App\Enums\ReviewStatus;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('approving a review changes its status', function () {
    actingAdminWithRole();
    $review = Review::factory()->pending()->create();

    $this->post(route('admin.reviews.status', ['id' => $review->id, 'status' => 'approved']))->assertRedirect();

    expect($review->fresh()->status)->toBe(ReviewStatus::Approved);
});

it('approving a review updates the product avg_rating through the untouched ReviewObserver', function () {
    actingAdminWithRole();
    $product = Product::factory()->create();
    $review = Review::factory()->pending()->create(['product_id' => $product->id, 'rating' => 4]);

    expect($product->fresh()->reviews_count)->toBe(0);

    $this->post(route('admin.reviews.status', ['id' => $review->id, 'status' => 'approved']));

    expect((float) $product->fresh()->avg_rating)->toBe(4.0);
    expect($product->fresh()->reviews_count)->toBe(1);
});

it('rejecting an approved review reverts the product avg_rating', function () {
    actingAdminWithRole();
    $product = Product::factory()->create();
    $review = Review::factory()->approved()->create(['product_id' => $product->id, 'rating' => 5]);

    // ReviewObserver::saved() already fired on create() above (approved
    // from the start), so avg_rating should already reflect it.
    expect((float) $product->fresh()->avg_rating)->toBe(5.0);

    $this->post(route('admin.reviews.status', ['id' => $review->id, 'status' => 'rejected']));

    expect((float) $product->fresh()->avg_rating)->toBe(0.0);
    expect($product->fresh()->reviews_count)->toBe(0);
});

it('ignores rating/comment/title submitted alongside a status update - they never change', function () {
    actingAdminWithRole();
    $review = Review::factory()->pending()->create([
        'rating' => 3,
        'title' => 'العنوان الأصلي',
        'comment' => 'النص الأصلي',
    ]);

    $this->post(route('admin.reviews.status', [
        'id' => $review->id,
        'status' => 'approved',
        'rating' => 1,
        'title' => 'عنوان مزوّر',
        'comment' => 'نص مزوّر',
    ]));

    $fresh = DB::table('reviews')->where('id', $review->id)->first();
    expect($fresh->rating)->toBe(3);
    expect($fresh->title)->toBe('العنوان الأصلي');
    expect($fresh->comment)->toBe('النص الأصلي');
    expect($fresh->status)->toBe('approved');
});

it('has no route for deleting a review', function () {
    expect(\Illuminate\Support\Facades\Route::has('admin.reviews.destroy'))->toBeFalse();
});

it('applies a bulk action only to the selected reviews, with avg_rating correct afterward', function () {
    actingAdminWithRole();
    $product = Product::factory()->create();
    $target = Review::factory()->pending()->create(['product_id' => $product->id, 'rating' => 5]);
    $untouched = Review::factory()->pending()->create(['product_id' => $product->id, 'rating' => 1]);

    $this->post(route('admin.reviews.bulk-action'), [
        'action' => 'approve',
        'ids' => [$target->id],
    ])->assertRedirect();

    expect($target->fresh()->status)->toBe(ReviewStatus::Approved);
    expect($untouched->fresh()->status)->toBe(ReviewStatus::Pending);
    expect((float) $product->fresh()->avg_rating)->toBe(5.0);
    expect($product->fresh()->reviews_count)->toBe(1);
});
