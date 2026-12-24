<?php

namespace App\Jobs;

use App\Services\Media\ImageVariants;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
use Intervention\Image\Exceptions\DecoderException;

class GenerateImageVariantsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 3;

    public function __construct(
        public readonly string $disk,
        public readonly string $path,
    ) {}

    public function handle(ImageVariants $variants): void
    {
        try {
            $variants->generate($this->disk, $this->path);
        } catch (DecoderException $e) {
            // Retrying can't fix an unreadable file. The site keeps
            // serving the original, so log it instead of failing.
            Log::warning('Image variants skipped: file could not be decoded.', [
                'disk' => $this->disk,
                'path' => $this->path,
            ]);
        }
    }
}
