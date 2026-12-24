<?php

use App\Models\Post;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');
    Storage::fake('public');
    actingAdminWithRole();
});

/**
 * The SEO picker's field name is nested (seo[ar][og_image]), unlike every
 * other picker, and FilePond posts the file under that same name.
 */
function uploadSeoImage(UploadedFile $file)
{
    return test()->post(route('admin.media.store'), ['seo' => ['ar' => ['og_image' => $file]]], ['Accept' => 'application/json']);
}

function postPayloadWithSeo(array $seo): array
{
    return [
        'status' => 'draft',
        'translations' => [
            'ar' => ['title' => 'مقال', 'content' => 'محتوى'],
            'en' => ['title' => 'Post', 'content' => 'Content'],
        ],
        'seo' => $seo,
    ];
}

it('accepts an upload under a nested field name', function () {
    $response = uploadSeoImage(UploadedFile::fake()->image('og.jpg', 1200, 630))->assertOk();

    Storage::disk('local')->assertExists('tmp-uploads/'.$response->json('id'));
});

it('still rejects a non-image under a nested field name', function () {
    uploadSeoImage(UploadedFile::fake()->create('notes.txt', 5, 'text/plain'))->assertStatus(422);
});

it('moves a product\'s SEO image to permanent storage on save', function () {
    $product = Product::factory()->create();
    $id = uploadSeoImage(UploadedFile::fake()->image('og.jpg', 1200, 630))->json('id');

    $this->putJson(route('admin.products.update', $product->id), ['seo' => ['ar' => ['title' => 'T', 'og_image' => $id]]])->assertOk();

    expect($product->seoMetas()->where('locale', 'ar')->value('og_image'))->toBe("seo/{$id}");
    Storage::disk('public')->assertExists("seo/{$id}");
    Storage::disk('local')->assertMissing("tmp-uploads/{$id}");
});

it('keeps a product\'s SEO image when saving without a new one', function () {
    $product = Product::factory()->create();
    $product->seoMetas()->create(['locale' => 'ar', 'title' => 'Old', 'og_image' => 'seo/existing.jpg']);

    // An untouched picker submits its field as an empty string.
    $this->putJson(route('admin.products.update', $product->id), ['seo' => ['ar' => ['title' => 'New', 'og_image' => '']]])->assertOk();

    $seo = $product->seoMetas()->where('locale', 'ar')->first();
    expect($seo->title)->toBe('New')->and($seo->og_image)->toBe('seo/existing.jpg');
});

it('moves a post\'s SEO image to permanent storage, and keeps it on a later save', function () {
    $id = uploadSeoImage(UploadedFile::fake()->image('og.jpg', 1200, 630))->json('id');

    $this->postJson(route('admin.posts.store'), postPayloadWithSeo(['ar' => ['title' => 'T', 'og_image' => $id]]))->assertSuccessful();

    $post = Post::firstOrFail();
    expect($post->seoMetas()->where('locale', 'ar')->value('og_image'))->toBe("seo/{$id}");
    Storage::disk('public')->assertExists("seo/{$id}");

    $this->putJson(route('admin.posts.update', $post->id), postPayloadWithSeo(['ar' => ['title' => 'T2', 'og_image' => '']]))->assertOk();
    expect($post->seoMetas()->where('locale', 'ar')->value('og_image'))->toBe("seo/{$id}");
});
