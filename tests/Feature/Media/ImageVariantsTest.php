<?php

use App\Jobs\GenerateImageVariantsJob;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Services\Media\ImageVariants;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function putFakeImage(string $path, int $width, int $height, string $disk = 'public'): void
{
    $file = UploadedFile::fake()->image(basename($path), $width, $height);
    Storage::disk($disk)->put($path, file_get_contents($file->getRealPath()));
}

it('writes one WebP copy per configured width, capped at the original', function (string $path) {
    Storage::fake('public');
    putFakeImage($path, 1200, 900);

    app(ImageVariants::class)->generate('public', $path);

    foreach ([320, 480, 768, 1024, 1200] as $width) {
        $info = getimagesizefromstring(Storage::disk('public')->get("products/a-variants/{$width}.webp"));
        expect($info[0])->toBe($width)
            ->and($info[1])->toBe((int) round($width * 0.75))
            ->and($info['mime'])->toBe('image/webp');
    }

    Storage::disk('public')->assertMissing('products/a-variants/1440.webp');
    Storage::disk('public')->assertExists($path);
})->with(['products/a.jpg', 'products/a.png']);

it('never upscales a small image and never exceeds the largest configured width', function () {
    Storage::fake('public');
    putFakeImage('brands/small.png', 100, 100);
    putFakeImage('banners/huge.jpg', 3000, 1000);
    $variants = app(ImageVariants::class);

    $variants->generate('public', 'brands/small.png');
    $variants->generate('public', 'banners/huge.jpg');

    expect($variants->srcset('public', 'brands/small.png'))->toEndWith('/100.webp 100w')->not->toContain(',');
    expect($variants->srcset('public', 'banners/huge.jpg'))->toEndWith('/2560.webp 2560w');
    expect($variants->url('public', 'banners/huge.jpg'))->toEndWith('/768.webp');
});

it('serves the original until the copies exist, then switches over', function () {
    Storage::fake('public');
    putFakeImage('posts/p.jpg', 900, 600);
    $variants = app(ImageVariants::class);

    expect($variants->url('public', 'posts/p.jpg'))->toEndWith('/posts/p.jpg')
        ->and($variants->srcset('public', 'posts/p.jpg'))->toBeNull();

    GenerateImageVariantsJob::dispatchSync('public', 'posts/p.jpg');

    expect($variants->url('public', 'posts/p.jpg'))->toEndWith('/p-variants/768.webp')
        ->and($variants->srcset('public', 'posts/p.jpg'))->toContain('320w', '900w');
});

it('keeps serving the original when the file cannot be decoded', function () {
    Storage::fake('public');
    Storage::disk('public')->put('brands/broken.jpg', 'not an image');

    GenerateImageVariantsJob::dispatchSync('public', 'brands/broken.jpg');

    expect(app(ImageVariants::class)->url('public', 'brands/broken.jpg'))->toEndWith('/brands/broken.jpg');
});

it('queues generation when a product image is linked', function () {
    Storage::fake('local');
    Queue::fake();
    actingAdminWithRole();
    $product = Product::factory()->create(['primary_category_id' => Category::factory()->create()->id]);

    $tempId = $this->postJson(route('admin.media.store'), [
        'image' => UploadedFile::fake()->image('photo.jpg', 640, 480),
    ])->json('id');

    $this->postJson(route('admin.products.images.store', $product->id), [
        'temp_id' => $tempId,
        'alt' => ['ar' => 'صورة', 'en' => 'Image'],
    ])->assertCreated();

    $path = ProductImage::firstOrFail()->path;
    Queue::assertPushed(GenerateImageVariantsJob::class, fn ($job) => $job->path === $path
        && $job->disk === config('filesystems.default'));
});

it('renders the hero banner as resized copies with high priority', function () {
    Storage::fake('public');
    putFakeImage('banners/hero.jpg', 1600, 640);
    Banner::factory()->create(['position' => 'hero', 'is_active' => true, 'image' => 'banners/hero.jpg', 'image_mobile' => null, 'starts_at' => null, 'ends_at' => null]);
    app(ImageVariants::class)->generate('public', 'banners/hero.jpg');

    $this->get('/ar')->assertOk()
        ->assertSee('banners/hero-variants/320.webp 320w', false)
        ->assertSee('fetchpriority="high"', false)
        ->assertDontSee('banners/hero.jpg', false);
});

it('queues only images without copies when backfilling', function () {
    Storage::fake('public');
    Queue::fake();
    putFakeImage('banners/done.jpg', 400, 200);
    putFakeImage('banners/todo.jpg', 400, 200);
    Banner::factory()->create(['image' => 'banners/done.jpg', 'image_mobile' => null]);
    Banner::factory()->create(['image' => 'banners/todo.jpg', 'image_mobile' => 'banners/gone.jpg']);
    app(ImageVariants::class)->generate('public', 'banners/done.jpg');

    $this->artisan('images:generate-variants')->assertSuccessful();

    Queue::assertPushed(GenerateImageVariantsJob::class, 1);
    Queue::assertPushed(GenerateImageVariantsJob::class, fn ($job) => $job->path === 'banners/todo.jpg');
});
