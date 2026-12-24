<?php

namespace App\Console\Commands;

use App\Jobs\GenerateImageVariantsJob;
use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Post;
use App\Models\ProductImage;
use App\Services\Media\ImageVariants;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Queues WebP copies for images uploaded before GenerateImageVariantsJob
 * existed. Safe to re-run: images that already have copies are skipped.
 */
class GenerateImageVariantsCommand extends Command
{
    protected $signature = 'images:generate-variants';

    protected $description = 'توليد نسخ WebP بالمقاسات المطلوبة للصور المرفوعة قبل كده';

    public function handle(ImageVariants $variants): int
    {
        // Product images live on the default disk; every other field goes
        // through HandlesMediaUploads, which always promotes to `public`.
        $sources = [
            [ProductImage::class, 'path', config('filesystems.default')],
            [Banner::class, 'image', 'public'],
            [Banner::class, 'image_mobile', 'public'],
            [Brand::class, 'logo', 'public'],
            [Category::class, 'image', 'public'],
            [Category::class, 'icon', 'public'],
            [Post::class, 'featured_image', 'public'],
        ];

        $queued = 0;
        $missing = 0;

        foreach ($sources as [$model, $column, $disk]) {
            foreach ($model::query()->whereNotNull($column)->distinct()->pluck($column) as $path) {
                if (! Storage::disk($disk)->exists($path)) {
                    $missing++;
                    $this->warn("ملف غير موجود: [{$disk}] {$path}");

                    continue;
                }

                if ($variants->exists($disk, $path)) {
                    continue;
                }

                GenerateImageVariantsJob::dispatch($disk, $path);
                $queued++;
            }
        }

        $this->info("اتبعت للـ queue: {$queued} — ملفات غير موجودة: {$missing}");

        return self::SUCCESS;
    }
}
