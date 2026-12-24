@extends('layouts.app')

@php
    $variantAttributeGroups = $product->variants
        ->flatMap(fn ($variant) => $variant->attributeValues)
        ->unique('id')
        ->groupBy(fn ($value) => $value->attribute_id)
        ->sortBy(fn ($values) => $values->first()->attribute->sort);

    $defaultVariant = collect($variants)->first(fn ($variant) => $variant['inStock']) ?? collect($variants)->first();
    $defaultValueIds = $defaultVariant['valueIds'] ?? [];
@endphp

@section('content')

    <div class="container py-10" data-module="product-variant-picker" data-variants="{{ json_encode($variants, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}" data-gallery="{{ json_encode($gallery, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}">
        <x-ui.breadcrumb :items="$breadcrumb" class="mb-6" />

        <div class="grid grid-cols-1 gap-10 lg:grid-cols-2">
            {{-- ============================================================
                 Gallery
            ============================================================ --}}
            <div>
                <div class="relative aspect-3/4 w-full overflow-hidden rounded-xl bg-surface">
                    @if ($gallery['all'] !== [])
                        <img
                            id="product-main-image"
                            src="{{ $gallery['all'][0]['url'] }}"
                            alt="{{ $gallery['all'][0]['alt'] }}"
                            width="{{ $gallery['all'][0]['width'] }}"
                            height="{{ $gallery['all'][0]['height'] }}"
                            @if ($gallery['all'][0]['srcset']) srcset="{{ $gallery['all'][0]['srcset'] }}" @endif
                            sizes="(min-width: 1024px) 50vw, 100vw"
                            fetchpriority="high"
                            class="h-full w-full object-cover"
                        >
                    @else
                        <img
                            id="product-main-image"
                            src="{{ asset('assets/images/Image_placeholder_products.png') }}"
                            alt="{{ $product->name }}"
                            width="1200"
                            height="1600"
                            class="h-full w-full object-cover"
                        >
                    @endif
                </div>

                @if (count($gallery['all']) > 1)
                    <div class="mt-3 grid grid-cols-5 gap-2" data-gallery-thumbnails>
                        @foreach ($gallery['all'] as $image)
                            <button
                                type="button"
                                data-gallery-thumb="{{ $image['index'] }}"
                                class="aspect-square overflow-hidden rounded-lg border border-line transition-colors duration-150 ease-smooth hover:border-border-interactive motion-reduce:transition-none"
                            >
                                <img src="{{ $image['url'] }}" @if ($image['srcset']) srcset="{{ $image['srcset'] }}" sizes="(min-width: 1024px) 10vw, 20vw" @endif loading="lazy" alt="{{ $image['alt'] }}" width="{{ $image['width'] }}" height="{{ $image['height'] }}" class="h-full w-full object-cover">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- ============================================================
                 Details
            ============================================================ --}}
            <div>
                @if ($product->brand)
                    <p class="text-sm text-muted">{{ $product->brand->name }}</p>
                @endif

                <h1 class="mt-1 text-2xl font-semibold text-ink md:text-3xl">{{ $product->name }}</h1>

                @if ($product->reviews_count > 0)
                    <div class="mt-2 flex items-center gap-2">
                        <x-ui.rating :value="(float) $product->avg_rating" size="sm" />
                        <span class="text-sm text-muted">({{ $product->reviews_count }})</span>
                    </div>
                @endif

                <div class="mt-4 flex items-center gap-2">
                    <p id="product-price" class="text-xl font-semibold text-ink">{{ $defaultVariant['price'] ?? money($product->base_price) }}</p>
                    @if ($defaultVariant['compareAtPrice'] ?? null)
                        <p id="product-compare-price" class="text-sm text-muted line-through">{{ $defaultVariant['compareAtPrice'] }}</p>
                    @else
                        <p id="product-compare-price" class="hidden text-sm text-muted line-through"></p>
                    @endif
                </div>

                <p id="product-availability" class="mt-2 text-sm {{ ($defaultVariant['inStock'] ?? false) ? 'text-success-700' : 'text-danger-700' }}">
                    {{ ($defaultVariant['inStock'] ?? false) ? __('product.in_stock') : __('product.out_of_stock') }}
                </p>

                <p class="mt-4 text-xs text-muted">{{ __('product.sku_label') }}: {{ $product->sku }}</p>

                @if ($product->short_description)
                    <p class="mt-4 text-sm text-muted">{{ $product->short_description }}</p>
                @endif

                {{-- ========================================================
                     Variant option pickers
                ======================================================== --}}
                @foreach ($variantAttributeGroups as $attributeId => $values)
                    @php
                        $attribute = $values->first()->attribute;
                        $isColor = $attribute->type === \App\Enums\AttributeType::Color;
                    @endphp
                    <div class="mt-6">
                        <h2 class="text-sm font-medium text-ink">{{ __('product.select_option', ['attribute' => $attribute->name]) }}</h2>
                        <div class="mt-2 flex flex-wrap items-center gap-2" data-attribute-group="{{ $attributeId }}">
                            @foreach ($values as $value)
                                <label class="cursor-pointer">
                                    <input
                                        type="radio"
                                        name="attribute-{{ $attributeId }}"
                                        value="{{ $value->id }}"
                                        class="peer sr-only"
                                        data-variant-option
                                        data-attribute-id="{{ $attributeId }}"
                                        data-value-id="{{ $value->id }}"
                                        @checked(in_array($value->id, $defaultValueIds, true))
                                    >
                                    @if ($isColor && $value->color_hex)
                                        <span
                                            class="block h-8 w-8 rounded-full border-2 border-line transition-colors duration-150 ease-smooth peer-checked:border-primary motion-reduce:transition-none"
                                            style="background-color: {{ $value->color_hex }}"
                                            title="{{ $value->value }}"
                                        ></span>
                                    @else
                                        <span class="block rounded-lg border border-line px-3 py-1.5 text-sm text-ink transition-colors duration-150 ease-smooth peer-checked:border-primary peer-checked:text-primary motion-reduce:transition-none">
                                            {{ $value->value }}
                                        </span>
                                    @endif
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endforeach

                {{-- ========================================================
                     Cart - Batch 4.4's scope. Permanently disabled here,
                     not a placeholder link - CLAUDE.md's own requirement
                     for this batch.
                ======================================================== --}}
                <x-ui.button size="lg" class="mt-8 w-full" :disabled="true" title="{{ __('product.add_to_cart_soon') }}">
                    {{ __('common.add_to_cart') }}
                </x-ui.button>

                @if ($nonVariantAttributes->isNotEmpty())
                    <dl class="mt-8 space-y-2 text-sm">
                        @foreach ($nonVariantAttributes as $attributeValue)
                            <div class="flex gap-2">
                                <dt class="text-muted">{{ $attributeValue->attribute->name }}:</dt>
                                <dd class="text-ink">{{ $attributeValue->value }}</dd>
                            </div>
                        @endforeach
                    </dl>
                @endif

                {{--
                    description is rich text (CKEditor, see admin's
                    _tab-translations.blade.php data-editor-lazy field) -
                    rendered raw, same trust boundary as the admin that
                    authored it. material/care_instructions are plain
                    strings (x-form.input in the admin, not the editor), so
                    they stay escaped like any other translated text.
                --}}
                @if ($product->description)
                    <div class="mt-8">
                        <h2 class="text-sm font-semibold text-ink">{{ __('product.description_heading') }}</h2>
                        <div class="mt-2 text-sm text-muted">{!! $product->description !!}</div>
                    </div>
                @endif

                @if ($product->material)
                    <div class="mt-4">
                        <h2 class="text-sm font-semibold text-ink">{{ __('product.material_heading') }}</h2>
                        <p class="mt-2 text-sm text-muted">{{ $product->material }}</p>
                    </div>
                @endif

                @if ($product->care_instructions)
                    <div class="mt-4">
                        <h2 class="text-sm font-semibold text-ink">{{ __('product.care_heading') }}</h2>
                        <p class="mt-2 text-sm text-muted">{{ $product->care_instructions }}</p>
                    </div>
                @endif
            </div>
        </div>

        {{-- ============================================================
             Reviews - Approved only, view-only (no submission form -
             reviews.user_id is NOT NULL with no customer accounts yet).
        ============================================================ --}}
        <section class="mt-16" data-module="product-reviews">
            <h2 class="text-xl font-semibold text-ink">{{ __('product.reviews_heading') }}</h2>

            @if ($reviews->isEmpty())
                <p class="mt-4 text-sm text-muted">{{ __('product.no_reviews') }}</p>
            @else
                <div data-reviews-list class="mt-6 space-y-6 divide-y divide-line">
                    @include('front.product._reviews')
                </div>

                @if ($reviews->hasMorePages())
                    <div data-reviews-skeleton hidden class="mt-6 space-y-6">
                        @for ($i = 0; $i < 3; $i++)
                            <x-ui.skeleton type="text" :lines="3" />
                        @endfor
                    </div>

                    <x-ui.button
                        variant="outline"
                        class="mt-8"
                        data-reviews-more
                        data-url="{{ route('ajax.products.reviews', $product->id) }}"
                        data-next-page="2"
                    >
                        {{ __('product.reviews_show_more') }}
                    </x-ui.button>
                @endif
            @endif
        </section>

        {{-- ============================================================
             Similar products - same primary category, max 4.
        ============================================================ --}}
        @if ($similarProducts->isNotEmpty())
            <section class="mt-16">
                <h2 class="text-xl font-semibold text-ink">{{ __('product.similar_heading') }}</h2>

                <div class="mt-6 grid grid-cols-2 gap-4 sm:grid-cols-4">
                    @foreach ($similarProducts as $similar)
                        <x-product-card
                            :name="$similar['name']"
                            :price="$similar['price']"
                            :original-price="$similar['originalPrice']"
                            :image="$similar['image']"
                            :image-srcset="$similar['imageSrcset']"
                            :image-alt="$similar['imageAlt']"
                            :image-width="$similar['imageWidth']"
                            :image-height="$similar['imageHeight']"
                            :discount-percent="$similar['discountPercent']"
                            :colors="$similar['colors']"
                            :href="$similar['href']"
                            :is-new="$similar['isNew']"
                            data-product-id="{{ $similar['productId'] }}"
                        />
                    @endforeach
                </div>
            </section>
        @endif
    </div>

    <script type="application/ld+json">{!! json_encode($schemaMarkup, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>

@endsection

@push('head')
    @if ($seoMeta->description)
        <meta name="description" content="{{ $seoMeta->description }}">
    @endif
@endpush
