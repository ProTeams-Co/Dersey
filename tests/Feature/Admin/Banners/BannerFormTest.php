<?php

use App\Models\Banner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function uploadTempBannerImage(string $name = 'banner.jpg'): string
{
    $response = test()->postJson(route('admin.media.store'), [
        'image' => UploadedFile::fake()->image($name, 1200, 400),
    ]);

    return $response->json('id');
}

function validBannerPayload(array $overrides = []): array
{
    return array_merge([
        'position' => 'hero',
        'image' => uploadTempBannerImage(),
        'starts_at' => '',
        'ends_at' => '',
        'link' => '',
        'translations' => [
            'ar' => ['title' => 'عنوان تجريبي', 'alt' => 'نص بديل تجريبي'],
            'en' => ['title' => 'Test title', 'alt' => 'Test alt text'],
        ],
    ], $overrides);
}

it('creates a banner with an image, moving the file out of tmp-uploads into permanent storage', function () {
    Storage::fake('local');
    Storage::fake('public');
    actingAdminWithRole();

    $tempId = uploadTempBannerImage();

    $this->post(route('admin.banners.store'), validBannerPayload(['image' => $tempId]))->assertRedirect();

    $stored = DB::table('banners')->where('position', 'hero')->value('image');

    Storage::disk('local')->assertMissing('tmp-uploads/'.$tempId);
    Storage::disk('public')->assertExists($stored);
    expect($stored)->toStartWith('banners/');
});

it('rejects creating a banner with no image, with a 422', function () {
    Storage::fake('local');
    Storage::fake('public');
    actingAdminWithRole();

    $response = $this->postJson(route('admin.banners.store'), validBannerPayload(['image' => '']));

    $response->assertStatus(422)->assertJsonValidationErrors('image');
    expect(Banner::count())->toBe(0);
});

it('stores an empty image_mobile as null, not a coerced value', function () {
    Storage::fake('local');
    Storage::fake('public');
    actingAdminWithRole();

    $this->post(route('admin.banners.store'), validBannerPayload())->assertRedirect();

    $raw = DB::table('banners')->orderByDesc('id')->first();

    expect($raw->image_mobile)->toBeNull();
});

it('rejects a missing alt in a single locale, with a 422', function () {
    Storage::fake('local');
    Storage::fake('public');
    actingAdminWithRole();

    $response = $this->postJson(route('admin.banners.store'), validBannerPayload([
        'translations' => [
            'ar' => ['title' => 'عنوان', 'alt' => 'نص بديل'],
            'en' => ['title' => 'Title', 'alt' => ''],
        ],
    ]));

    $response->assertStatus(422)->assertJsonValidationErrors('translations.en.alt');
    expect(Banner::count())->toBe(0);
});

it('rejects ends_at before starts_at, with a 422', function () {
    Storage::fake('local');
    Storage::fake('public');
    actingAdminWithRole();

    $response = $this->postJson(route('admin.banners.store'), validBannerPayload([
        'starts_at' => now()->addWeek()->format('Y-m-d\TH:i'),
        'ends_at' => now()->format('Y-m-d\TH:i'),
    ]));

    $response->assertStatus(422)->assertJsonValidationErrors('ends_at');
});

it('accepts ends_at when starts_at is empty', function () {
    Storage::fake('local');
    Storage::fake('public');
    actingAdminWithRole();

    $response = $this->postJson(route('admin.banners.store'), validBannerPayload([
        'ends_at' => now()->addWeek()->format('Y-m-d\TH:i'),
    ]));

    $response->assertOk();
    expect(Banner::count())->toBe(1);
});

it('accepts an internal path as the link', function () {
    Storage::fake('local');
    Storage::fake('public');
    actingAdminWithRole();

    $this->post(route('admin.banners.store'), validBannerPayload(['link' => '/categories/dresses']))->assertRedirect();

    expect(DB::table('banners')->value('link'))->toBe('/categories/dresses');
});

it('accepts a full external URL as the link', function () {
    Storage::fake('local');
    Storage::fake('public');
    actingAdminWithRole();

    $this->post(route('admin.banners.store'), validBannerPayload(['link' => 'https://example.com/summer']))->assertRedirect();

    expect(DB::table('banners')->value('link'))->toBe('https://example.com/summer');
});

it('leaves the existing image untouched when editing without uploading a new one', function () {
    Storage::fake('local');
    Storage::fake('public');
    actingAdminWithRole();
    Storage::disk('public')->put('banners/existing.jpg', 'already-there');
    $banner = Banner::factory()->create(['image' => 'banners/existing.jpg']);

    $response = $this->put(route('admin.banners.update', $banner->id), [
        'position' => $banner->position->value,
        'image' => '',
        'translations' => [
            'ar' => ['title' => 'عنوان معدّل', 'alt' => 'نص بديل'],
            'en' => ['title' => 'Edited title', 'alt' => 'Alt text'],
        ],
    ]);

    $response->assertRedirect();
    expect(DB::table('banners')->where('id', $banner->id)->value('image'))->toBe('banners/existing.jpg');
});

it('ignores clicks_count submitted through the form', function () {
    Storage::fake('local');
    Storage::fake('public');
    actingAdminWithRole();

    $this->post(route('admin.banners.store'), validBannerPayload(['clicks_count' => 999]))->assertRedirect();

    expect(DB::table('banners')->value('clicks_count'))->toBe(0);
});
