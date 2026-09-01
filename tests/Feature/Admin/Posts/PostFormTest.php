<?php

use App\Models\Post;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function uploadTempPostImage(string $name = 'featured.jpg'): string
{
    $response = test()->postJson(route('admin.media.store'), [
        'image' => UploadedFile::fake()->image($name, 1200, 630),
    ]);

    return $response->json('id');
}

function validPostPayload(array $overrides = []): array
{
    return array_merge([
        'status' => 'draft',
        'translations' => [
            'ar' => ['title' => 'مقال تجريبي', 'content' => 'محتوى تجريبي'],
            'en' => ['title' => 'Test post', 'content' => 'Test content'],
        ],
    ], $overrides);
}

it('rejects a scheduled post with no future published_at, with a 422', function () {
    actingAdminWithRole();

    $response = $this->postJson(route('admin.posts.store'), validPostPayload([
        'status' => 'scheduled',
    ]));

    $response->assertStatus(422)->assertJsonValidationErrors('published_at');
});

it('rejects a scheduled post with a past published_at, with a 422', function () {
    actingAdminWithRole();

    $response = $this->postJson(route('admin.posts.store'), validPostPayload([
        'status' => 'scheduled',
        'published_at' => now()->subDay()->format('Y-m-d\TH:i'),
    ]));

    $response->assertStatus(422)->assertJsonValidationErrors('published_at');
});

it('defaults published_at to now when publishing with no date submitted', function () {
    actingAdminWithRole();

    $this->post(route('admin.posts.store'), validPostPayload(['status' => 'published']))->assertRedirect();

    $publishedAt = DB::table('posts')->value('published_at');

    expect($publishedAt)->not->toBeNull();
    expect(\Illuminate\Support\Carbon::parse($publishedAt)->diffInMinutes(now()))->toBeLessThan(2);
});

it('syncs tags - adding and removing', function () {
    actingAdminWithRole();
    $tagA = Tag::factory()->create();
    $tagB = Tag::factory()->create();

    $post = Post::factory()->create();
    $post->tags()->sync([$tagA->id]);

    $this->put(route('admin.posts.update', $post->id), [
        'status' => $post->status->value,
        'tag_ids' => [$tagB->id],
        'translations' => [
            'ar' => ['title' => $post->translate('ar')->title, 'content' => $post->translate('ar')->content],
            'en' => ['title' => $post->translate('en')->title, 'content' => $post->translate('en')->content],
        ],
    ])->assertRedirect();

    expect($post->tags()->pluck('tags.id')->all())->toBe([$tagB->id]);
});

it('saves the SEO tab in both locales into seo_metas', function () {
    actingAdminWithRole();
    $post = Post::factory()->create();

    $this->put(route('admin.posts.update', $post->id), [
        'status' => $post->status->value,
        'translations' => [
            'ar' => ['title' => $post->translate('ar')->title, 'content' => $post->translate('ar')->content],
            'en' => ['title' => $post->translate('en')->title, 'content' => $post->translate('en')->content],
        ],
        'seo' => [
            'ar' => ['title' => 'عنوان SEO عربي', 'description' => 'وصف SEO عربي'],
            'en' => ['title' => 'SEO title EN', 'description' => 'SEO description EN'],
        ],
    ])->assertRedirect();

    $arSeo = DB::table('seo_metas')->where('seoable_type', Post::class)->where('seoable_id', $post->id)->where('locale', 'ar')->first();
    $enSeo = DB::table('seo_metas')->where('seoable_type', Post::class)->where('seoable_id', $post->id)->where('locale', 'en')->first();

    expect($arSeo->title)->toBe('عنوان SEO عربي');
    expect($enSeo->title)->toBe('SEO title EN');
});

it('leaves the existing featured_image untouched when editing without uploading a new one', function () {
    Storage::fake('public');
    actingAdminWithRole();
    Storage::disk('public')->put('posts/existing.jpg', 'bytes');
    $post = Post::factory()->create(['featured_image' => 'posts/existing.jpg']);

    $this->put(route('admin.posts.update', $post->id), [
        'status' => $post->status->value,
        'featured_image' => '',
        'translations' => [
            'ar' => ['title' => $post->translate('ar')->title, 'content' => $post->translate('ar')->content],
            'en' => ['title' => $post->translate('en')->title, 'content' => $post->translate('en')->content],
        ],
    ])->assertRedirect();

    expect(DB::table('posts')->where('id', $post->id)->value('featured_image'))->toBe('posts/existing.jpg');
});
