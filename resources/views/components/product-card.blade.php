@props([
    'name' => null,
    'price' => null,
    'originalPrice' => null,
    'image' => null,
    'imageSrcset' => null,
    'imageAlt' => '',
    'imageWidth' => null,
    'imageHeight' => null,
    'discountPercent' => null,
    'colors' => [],
    'href' => '#',
    'isNew' => false,
    'eager' => false, // true for cards visible without scrolling
])

@php
    /**
     * Two shapes a $colors entry can take: ['token' => ..., 'label' => ...]
     * (a fixed design-system swatch, the original behavior) or
     * ['hex' => ..., 'label' => ...] (a real AttributeValue.color_hex,
     * Batch 4.2 - real product variant colors). The token map stays a
     * closed PHP array on purpose (Tailwind's build-time scanner only
     * picks up class names literally present in source - a dynamically
     * interpolated bg-{{ $token }} would silently generate no CSS).
     * `hex` bypasses that entirely via an inline style - CLAUDE.md's hex
     * ban is about the design system's own fixed palette (theme.css),
     * not arbitrary per-record data a real admin entered through
     * AttributeValue.color_hex; there is no token this data could ever
     * map onto. Documented as an explicit exception in CLAUDE.md §9.
     */
    $swatches = [
        'ink' => 'bg-ink',
        'primary' => 'bg-primary',
        'accent' => 'bg-accent',
        'success' => 'bg-success',
        'warning' => 'bg-warning',
        'danger' => 'bg-danger',
        'muted' => 'bg-muted',
        'canvas' => 'bg-canvas',
    ];
@endphp

<div {{ $attributes->merge(['class' => 'group/card w-full']) }}>
    <a href="{{ $href }}" class="block focus-visible:outline-none">
        {{-- Fixed aspect-ratio, not a min-height guess — the box is reserved
             before the image ever loads, so CLS is zero regardless of when
             (or whether) it finishes loading. --}}
        <div class="relative aspect-3/4 w-full overflow-hidden rounded-xl bg-surface">
            @if ($image)
                <img
                    src="{{ $image }}"
                    @if ($imageSrcset) srcset="{{ $imageSrcset }}" sizes="(min-width: 1024px) 25vw, (min-width: 640px) 33vw, 50vw" @endif
                    alt="{{ $imageAlt }}"
                    width="{{ $imageWidth }}"
                    height="{{ $imageHeight }}"
                    loading="{{ $eager ? 'eager' : 'lazy' }}"
                    class="h-full w-full object-cover transition-transform duration-350 ease-smooth group-hover/card:scale-105 motion-reduce:transition-none motion-reduce:group-hover/card:scale-100"
                >
            @else
                {{-- No primary image at all - a real gap in the catalog data,
                     not a loading state, so this is a permanent placeholder
                     (the shared on-brand one, not a bare icon), not a
                     skeleton. --}}
                <img
                    src="{{ asset('assets/images/Image_placeholder_products.png') }}"
                    alt="{{ $imageAlt }}"
                    width="1200"
                    height="1600"
                    loading="{{ $eager ? 'eager' : 'lazy' }}"
                    class="h-full w-full object-cover"
                >
            @endif

            @if ($discountPercent)
                <x-ui.badge variant="danger" class="absolute start-3 top-3">-{{ $discountPercent }}%</x-ui.badge>
            @elseif ($isNew)
                <x-ui.badge variant="success" class="absolute start-3 top-3">{{ __('common.badge_new') }}</x-ui.badge>
            @endif

            <button
                type="button"
                aria-label="{{ __('common.add_to_cart') }}"
                class="absolute bottom-3 end-3 flex h-10 w-10 items-center justify-center rounded-full bg-canvas text-ink opacity-0 shadow-md transition-opacity duration-150 ease-smooth group-hover/card:opacity-100 group-focus-within/card:opacity-100 motion-reduce:transition-none motion-reduce:opacity-100"
            >
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4" aria-hidden="true">
                    <path d="M16 10a4 4 0 0 1-8 0" /><path d="M3.103 6.034h17.794" />
                    <path d="M3.4 5.467a2 2 0 0 0-.4 1.2V20a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6.667a2 2 0 0 0-.4-1.2l-2-2.667A2 2 0 0 0 17 2H7a2 2 0 0 0-1.6.8z" />
                </svg>
            </button>
        </div>

        <div class="mt-3">
            <p class="truncate text-sm text-ink">{{ $name }}</p>

            <div class="mt-1 flex items-center gap-2">
                @if ($price !== null)
                    <p class="text-sm font-semibold text-ink">{{ money($price) }}</p>
                @endif
                @if ($originalPrice)
                    <p class="text-xs text-muted line-through">{{ money($originalPrice) }}</p>
                @endif
            </div>

            @if (count($colors))
                <div class="mt-2 flex items-center gap-1.5">
                    @foreach ($colors as $color)
                        @if (isset($color['hex']))
                            <span
                                class="h-3.5 w-3.5 rounded-full border border-line"
                                style="background-color: {{ $color['hex'] }}"
                                title="{{ $color['label'] ?? '' }}"
                            ></span>
                        @else
                            <span
                                class="h-3.5 w-3.5 rounded-full border border-line {{ $swatches[$color['token']] ?? $swatches['muted'] }}"
                                title="{{ $color['label'] ?? '' }}"
                            ></span>
                        @endif
                    @endforeach
                </div>
            @endif
        </div>
    </a>
</div>
