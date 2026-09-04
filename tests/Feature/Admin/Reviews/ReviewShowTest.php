<?php

use App\Models\Review;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('renders the review details page, showing images and the order', function () {
    actingAdminWithRole();
    $review = Review::factory()->verified()->create([
        'images' => ['reviews/one.jpg', 'reviews/two.jpg'],
    ]);

    $response = $this->get(route('admin.reviews.show', $review->id));

    $response->assertOk();
    $response->assertSee('reviews/one.jpg', false);
    $response->assertSee($review->orderItem->order->order_number);
});

it('loads the review details page with a fixed, small query count - no N+1', function () {
    actingAdminWithRole();
    $review = Review::factory()->verified()->withReply()->create();

    $this->get(route('admin.reviews.show', $review->id));
    DB::flushQueryLog();
    DB::enableQueryLog();
    $this->get(route('admin.reviews.show', $review->id));
    $queries = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($queries)->toBeLessThanOrEqual(10);
});
