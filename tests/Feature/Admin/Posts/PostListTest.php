<?php

use App\Enums\PostStatus;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

it('renders the posts list for an authorized admin, and denies an unauthorized one', function () {
    actingAdminWithRole();
    Post::factory()->count(3)->create();

    $this->get(route('admin.posts.index'))->assertOk();
});

it('denies a non-permitted admin from viewing the posts list', function () {
    actingAdminWithRole('support');

    $this->get(route('admin.posts.index'))->assertForbidden();
});

it('registers pages.* and posts.* permissions, but not reviews.*', function () {
    actingAdminWithRole();

    expect(Permission::where('name', 'like', 'pages.%')->where('guard_name', 'admin')->count())->toBe(4);
    expect(Permission::where('name', 'like', 'posts.%')->where('guard_name', 'admin')->count())->toBe(4);
    expect(Permission::where('name', 'like', 'reviews.%')->where('guard_name', 'admin')->count())->toBe(0);
});

it('filters by category, status, and tag', function () {
    actingAdminWithRole();

    $category = PostCategory::factory()->create();
    $tag = Tag::factory()->create();

    $matching = Post::factory()->create(['post_category_id' => $category->id, 'status' => PostStatus::Draft]);
    $matching->tags()->attach($tag->id);

    Post::factory()->create(['status' => PostStatus::Draft]); // different category, no tag

    $categoryResponse = $this->getJson(route('admin.posts.index', ['filter' => ['post_category_id' => $category->id]]));
    expect(collect($categoryResponse->json('rows'))->pluck('id'))->toContain($matching->id)->toHaveCount(1);

    $statusResponse = $this->getJson(route('admin.posts.index', ['filter' => ['status' => 'draft']]));
    expect(collect($statusResponse->json('rows'))->pluck('id'))->toHaveCount(2);

    $tagResponse = $this->getJson(route('admin.posts.index', ['filter' => ['tag' => $tag->id]]));
    expect(collect($tagResponse->json('rows'))->pluck('id'))->toContain($matching->id)->toHaveCount(1);
});

it('never repeats or drops a row across two consecutive sorted pages', function () {
    actingAdminWithRole();

    Post::factory()->count(35)->create(['published_at' => now()->subDay()]);

    $page1 = collect($this->getJson(route('admin.posts.index', ['sort' => 'published_at', 'direction' => 'asc', 'page' => 1]))->json('rows'))->pluck('id');
    $page2 = collect($this->getJson(route('admin.posts.index', ['sort' => 'published_at', 'direction' => 'asc', 'page' => 2]))->json('rows'))->pluck('id');

    expect($page1->intersect($page2))->toHaveCount(0);
    expect($page1->count() + $page2->count())->toBe(35);
});

it('loads the posts list with a fixed query count regardless of row count - no N+1', function () {
    actingAdminWithRole();
    $category = PostCategory::factory()->create();
    $tag = Tag::factory()->create();

    $makePosts = function (int $count) use ($category, $tag) {
        for ($i = 0; $i < $count; $i++) {
            $post = Post::factory()->create(['post_category_id' => $category->id]);
            $post->tags()->attach($tag->id);
        }
    };

    $makePosts(5);
    $this->getJson(route('admin.posts.index'));
    DB::flushQueryLog();
    DB::enableQueryLog();
    $this->getJson(route('admin.posts.index'));
    $five = count(DB::getQueryLog());
    DB::disableQueryLog();

    $makePosts(45);
    DB::flushQueryLog();
    DB::enableQueryLog();
    $this->getJson(route('admin.posts.index'));
    $fifty = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($five)->toBe($fifty);
});
