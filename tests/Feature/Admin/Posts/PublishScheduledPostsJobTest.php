<?php

use App\Enums\PostStatus;
use App\Jobs\PublishScheduledPostsJob;
use App\Models\Post;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('publishes a scheduled post whose published_at has passed, and leaves a future one untouched', function () {
    $due = Post::factory()->create(['status' => PostStatus::Scheduled, 'published_at' => now()->subMinute()]);
    $future = Post::factory()->create(['status' => PostStatus::Scheduled, 'published_at' => now()->addWeek()]);

    (new PublishScheduledPostsJob)->handle();

    expect($due->fresh()->status)->toBe(PostStatus::Published);
    expect($future->fresh()->status)->toBe(PostStatus::Scheduled);
});
