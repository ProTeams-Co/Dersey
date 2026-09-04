<?php

use App\Models\Review;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('adds a reply, setting replied_by to the acting admin and replied_at to now', function () {
    $admin = actingAdminWithRole();
    $review = Review::factory()->pending()->create();

    $this->post(route('admin.reviews.reply', $review->id), [
        'admin_reply' => 'شكرًا لتقييمك.',
    ])->assertRedirect();

    $fresh = $review->fresh();
    expect($fresh->admin_reply)->toBe('شكرًا لتقييمك.');
    expect($fresh->replied_by)->toBe($admin->id);
    expect($fresh->replied_at)->not->toBeNull();
    expect($fresh->replied_at->diffInMinutes(now()))->toBeLessThan(2);
});

it('updates replied_at when the reply is edited', function () {
    actingAdminWithRole();
    $review = Review::factory()->withReply()->create(['replied_at' => now()->subDays(3)]);
    $originalRepliedAt = $review->replied_at;

    $this->post(route('admin.reviews.reply', $review->id), [
        'admin_reply' => 'رد معدَّل.',
    ]);

    $fresh = $review->fresh();
    expect($fresh->admin_reply)->toBe('رد معدَّل.');
    expect($fresh->replied_at->gt($originalRepliedAt))->toBeTrue();
});

it('clears all three reply fields to null when the reply is deleted', function () {
    actingAdminWithRole();
    $review = Review::factory()->withReply()->create();

    $this->delete(route('admin.reviews.reply.destroy', $review->id))->assertRedirect();

    $fresh = $review->fresh();
    expect($fresh->admin_reply)->toBeNull();
    expect($fresh->replied_at)->toBeNull();
    expect($fresh->replied_by)->toBeNull();
});

it('allows replying to a pending review - no approval required first', function () {
    actingAdminWithRole();
    $review = Review::factory()->pending()->create();

    $this->post(route('admin.reviews.reply', $review->id), [
        'admin_reply' => 'رد على مراجعة لسه معلّقة.',
    ])->assertRedirect();

    expect($review->fresh()->admin_reply)->toBe('رد على مراجعة لسه معلّقة.');
    expect($review->fresh()->status)->toBe(\App\Enums\ReviewStatus::Pending);
});
