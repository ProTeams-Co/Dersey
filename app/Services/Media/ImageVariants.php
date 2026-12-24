<?php

namespace App\Services\Media;

use App\Support\Cache\CacheKeys;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\ImageManager;
use RuntimeException;

/**
 * Resized WebP copies of an uploaded image, sized by config('dersey.media').
 *
 * Copies live next to the original in "{name}-variants/{width}.webp",
 * with a manifest.json written LAST - so a manifest means every copy it
 * lists really exists. Until then url()/srcset() fall back to the original,
 * which is why a pending queue job never shows a broken image.
 *
 * No database column on purpose: upload paths are UUIDs and never reused,
 * so what exists for a path can't go stale and is safe to cache.
 */
class ImageVariants
{
    /** Width aimed for by a plain src, for clients that ignore srcset. */
    private const DEFAULT_WIDTH = 768;

    /** Seconds before looking again for copies that aren't there yet. */
    private const MISSING_TTL = 600;

    public function generate(string $disk, string $path): void
    {
        $storage = Storage::disk($disk);

        // GD re-encoding drops EXIF (GPS included); Intervention applies
        // the EXIF orientation first, so photos stay upright.
        $image = ImageManager::gd()->read($storage->get($path));
        $widths = $this->targetWidths($image->width());

        // Largest first: each step shrinks the previous one in place, so
        // only one decoded copy of a big photo is held in memory.
        foreach (array_reverse($widths) as $width) {
            $encoded = $image->scaleDown(width: $width)->toWebp(config('dersey.media.quality'));
            $this->put($disk, $this->variantPath($path, $width), (string) $encoded);
        }

        $this->put($disk, $this->manifestPath($path), json_encode($widths));

        Cache::forever(CacheKeys::imageVariants($disk, $path), $widths);
    }

    public function exists(string $disk, string $path): bool
    {
        return Storage::disk($disk)->exists($this->manifestPath($path));
    }

    public function url(string $disk, string $path): string
    {
        $widths = $this->widths($disk, $path);

        if ($widths === []) {
            return Storage::disk($disk)->url($path);
        }

        $width = collect($widths)->first(fn (int $w) => $w >= self::DEFAULT_WIDTH) ?? max($widths);

        return Storage::disk($disk)->url($this->variantPath($path, $width));
    }

    public function srcset(string $disk, string $path): ?string
    {
        $widths = $this->widths($disk, $path);

        if ($widths === []) {
            return null;
        }

        return collect($widths)
            ->map(fn (int $w) => Storage::disk($disk)->url($this->variantPath($path, $w))." {$w}w")
            ->implode(', ');
    }

    /**
     * @return list<int>
     */
    private function widths(string $disk, string $path): array
    {
        $key = CacheKeys::imageVariants($disk, $path);
        $cached = Cache::get($key);

        if ($cached !== null) {
            return $cached;
        }

        $manifest = $this->exists($disk, $path) ? Storage::disk($disk)->get($this->manifestPath($path)) : null;
        $widths = $manifest ? (json_decode($manifest, true) ?: []) : [];

        $widths === []
            ? Cache::put($key, [], self::MISSING_TTL)
            : Cache::forever($key, $widths);

        return $widths;
    }

    /**
     * Never upscales. An original that falls between two configured sizes
     * keeps its own width as the largest copy.
     *
     * @return list<int>
     */
    private function targetWidths(int $originalWidth): array
    {
        $sizes = config('dersey.media.sizes');

        return collect($sizes)
            ->filter(fn (int $size) => $size < $originalWidth)
            ->push(min($originalWidth, max($sizes)))
            ->unique()
            ->sort()
            ->values()
            ->all();
    }

    private function put(string $disk, string $path, string $contents): void
    {
        // Disks here are configured with throw=false, so a failed write
        // only shows up as a false return value.
        if (! Storage::disk($disk)->put($path, $contents)) {
            throw new RuntimeException("Could not write image variant [{$path}] to disk [{$disk}].");
        }
    }

    private function variantPath(string $path, int $width): string
    {
        return $this->directory($path)."/{$width}.webp";
    }

    private function manifestPath(string $path): string
    {
        return $this->directory($path).'/manifest.json';
    }

    private function directory(string $path): string
    {
        return pathinfo($path, PATHINFO_DIRNAME).'/'.pathinfo($path, PATHINFO_FILENAME).'-variants';
    }
}
