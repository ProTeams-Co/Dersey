<?php

namespace Database\Seeders;

use App\Jobs\GenerateImageVariantsJob;
use App\Models\Banner;
use App\Models\Product;
use App\Services\Media\ImageVariants;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Ramsey\Uuid\Uuid;
use RuntimeException;

/**
 * Temporary catalog and hero photos, stored the way an admin upload is:
 * its own file per product, a UUID name, real dimensions, WebP copies.
 *
 * The source photos are not in git and must never ship (CLAUDE.md §19), so
 * this does nothing in production or on a machine that doesn't have them.
 */
class PlaceholderImageSeeder extends Seeder
{
    private const SOURCE = 'assets/_PLACEHOLDER_NOT_FOR_PRODUCTION';

    /**
     * Gallery sets, first photo primary, second the one the card will swap
     * to on hover. Only the black pair shares a garment color; the others
     * stay in one tone (cool, then neutral). The pink one matches nothing,
     * so it only ever appears third, inside the product page's gallery.
     */
    private const SETS = [
        ['7.jpg', '1.jpg'],
        ['3.jpg', '4.jpg'],
        ['5.jpg', '2.jpg', '6.jpg'],
    ];

    public function run(ImageVariants $variants): void
    {
        if (app()->isProduction() || ! is_file($this->source('hero.png'))) {
            $this->command?->warn('Placeholder photos not found - products and the hero keep their built-in placeholders.');

            return;
        }

        $this->seedProducts($variants);
        $this->seedHero($variants);
    }

    private function seedProducts(ImageVariants $variants): void
    {
        $disk = config('filesystems.default');
        $products = Product::query()->with('translations')->withCount('images')->orderBy('id')->get();

        foreach ($products as $index => $product) {
            // Never touches a product that already has photos, real or seeded.
            if ($product->images_count > 0) {
                continue;
            }

            foreach (self::SETS[$index % count(self::SETS)] as $sort => $file) {
                $path = $this->store($variants, $disk, "products/{$product->id}", $file);
                [$width, $height] = getimagesize($this->source($file));

                $product->images()->create([
                    'path' => $path,
                    'alt' => [
                        'ar' => $product->translate('ar')?->name,
                        'en' => $product->translate('en')?->name,
                    ],
                    'sort' => $sort,
                    'is_primary' => $sort === 0,
                    'width' => $width,
                    'height' => $height,
                ]);
            }
        }
    }

    private function seedHero(ImageVariants $variants): void
    {
        // Only replaces BannerSeeder's own placeholder, not an admin's banner.
        $banner = Banner::query()->where('image', 'banners/placeholder-hero.png')->first();

        $banner?->update(['image' => $this->store($variants, 'public', 'banners', 'hero.png')]);
    }

    /**
     * The UUID is derived from the target folder and the file's own bytes:
     * re-seeding reuses the same file instead of piling up orphans, while a
     * replaced photo still gets a new name, so no cached copy can go stale.
     */
    private function store(ImageVariants $variants, string $disk, string $directory, string $file): string
    {
        $contents = file_get_contents($this->source($file));
        $name = Uuid::uuid5(Uuid::NAMESPACE_URL, $directory.'/'.sha1($contents));
        $path = "{$directory}/{$name}.".pathinfo($file, PATHINFO_EXTENSION);

        Storage::disk($disk)->put($path, $contents);

        if (! $variants->exists($disk, $path)) {
            // Sync, so the check below really proves the copies are there.
            GenerateImageVariantsJob::dispatchSync($disk, $path);
        }

        if (! $variants->exists($disk, $path)) {
            throw new RuntimeException("No image variants were generated for [{$path}].");
        }

        return $path;
    }

    private function source(string $file): string
    {
        return public_path(self::SOURCE.'/'.$file);
    }
}
