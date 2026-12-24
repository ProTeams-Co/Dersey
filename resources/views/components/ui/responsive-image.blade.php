@props([
    'path',
    'disk' => 'public',
    'sizes' => '100vw',
])

{{-- An uploaded image, served as its resized WebP copies (ImageVariants).
     Falls back to the original while the copies are still being generated.
     Pass width/height/alt/loading/class as normal <img> attributes. --}}
@inject('variants', 'App\Services\Media\ImageVariants')

@php
    $srcset = $variants->srcset($disk, $path);
@endphp

<img
    src="{{ $variants->url($disk, $path) }}"
    @if ($srcset) srcset="{{ $srcset }}" sizes="{{ $sizes }}" @endif
    {{ $attributes }}
>
