@extends('layouts.app')

@php
    // Fixed per-placement dimensions, not stored columns - banners.image/
    // categories.image have none (CLAUDE.md §19, Batch 3.5-B decision 2:
    // aspect-ratio comes from each placement's own design, not the
    // uploaded image's real size). Chosen once here so every <img> for
    // these fields still carries real width/height attributes.
    $heroDimensions = ['width' => 2100, 'height' => 900];
    $midFooterDimensions = ['width' => 1600, 'height' => 400];
    $categoryDimensions = ['width' => 400, 'height' => 400];
    $postDimensions = ['width' => 640, 'height' => 400];

    $imageVariants = app(\App\Services\Media\ImageVariants::class);

    // Static design assets (public/assets/images/) - not user uploads, so
    // not served through any Storage disk. Real intrinsic size of each
    // file (not the placement's own logical dimensions above) so the
    // width/height attributes stay accurate for whichever asset actually
    // renders.
    $categoryPlaceholder = ['src' => asset('assets/images/Image_placeholder_category_header.png'), 'width' => 800, 'height' => 800];
    $postPlaceholder = ['src' => asset('assets/images/Image_placeholder_blog.png'), 'width' => 1280, 'height' => 800];
@endphp

@section('content')

    @isset($heroBanner)
        {{-- ============================================================
             Hero
        ============================================================ --}}
        <section class="relative">
            {{-- The photo has its empty side at the right, where Arabic text
                 starts. English starts at the left, so the photo is mirrored
                 to bring the empty side there. On this wrapper, not the image:
                 the image's own entrance animates its transform. --}}
            <div class="overflow-hidden bg-surface ltr:-scale-x-100">
                <picture>
                    @if ($heroBanner->image_mobile)
                        <source media="(max-width: 767px)" srcset="{{ $imageVariants->srcset('public', $heroBanner->image_mobile) ?? $imageVariants->url('public', $heroBanner->image_mobile) }}" sizes="100vw">
                    @endif
                    {{-- sizes: the photo is 21:9, so filling a square phone crop
                         draws it 21/9 (about 234%) of the screen's width. --}}
                    <x-ui.responsive-image
                        :path="$heroBanner->image"
                        sizes="(min-width: 768px) 100vw, 234vw"
                        alt="{{ $heroBanner->alt }}"
                        fetchpriority="high"
                        width="{{ $heroDimensions['width'] }}"
                        height="{{ $heroDimensions['height'] }}"
                        class="aspect-square w-full animate-hero-image object-cover object-[25%_50%] motion-reduce:animate-none md:aspect-21/9 md:object-center"
                    />
                </picture>
            </div>

            @if ($heroBanner->title || $heroBanner->subtitle || $heroBanner->button_text)
                {{-- Below the photo on phones, over its empty side from md up. --}}
                <div class="container pt-6 pb-8 md:absolute md:inset-0 md:flex md:items-center md:py-0">
                    <div class="md:w-[46%]">
                        @if ($heroBanner->title)
                            <h1 class="animate-hero-text text-5xl font-semibold text-ink motion-reduce:animate-none md:text-4xl lg:text-6xl xl:text-7xl 2xl:text-8xl rtl:leading-[1.15] rtl:tracking-normal">{{ $heroBanner->title }}</h1>
                        @endif

                        @if ($heroBanner->subtitle)
                            <p class="mt-2 animate-hero-text text-lg text-ink [animation-delay:120ms] motion-reduce:animate-none md:mt-4 lg:mt-6 lg:text-xl">{{ $heroBanner->subtitle }}</p>
                        @endif

                        @if ($heroBanner->button_text && $heroBanner->link)
                            <x-ui.button
                                :href="route('front.banner.click', $heroBanner)"
                                variant="outline"
                                size="lg"
                                class="mt-5 animate-hero-text border-ink [animation-delay:240ms] motion-reduce:animate-none md:mt-8 lg:mt-10"
                            >
                                {{ $heroBanner->button_text }}
                            </x-ui.button>
                        @endif
                    </div>
                </div>
            @endif
        </section>
    @endisset

    {{-- ============================================================
         Categories - roots only, real data shared with the header/
         footer/mobile-nav via the same NavigationService cache (no extra
         query for this section).
    ============================================================ --}}
    <section class="container py-16 md:py-20">
        <h2 class="text-center text-2xl text-ink md:text-3xl">{{ __('home.categories_heading') }}</h2>

        <div class="mt-10 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6">
            @foreach ($categories as $category)
                <a href="{{ \App\Models\Category::seoPath($category, $category->slug, app()->getLocale()) }}" data-category-id="{{ $category->id }}" class="group text-center">
                    <div class="mx-auto flex aspect-square w-full items-center justify-center overflow-hidden rounded-full bg-surface">
                        @if ($category->image)
                            <x-ui.responsive-image
                                :path="$category->image"
                                sizes="(min-width: 1024px) 16vw, (min-width: 640px) 33vw, 50vw"
                                alt="{{ __('home.category_image_alt', ['name' => $category->name]) }}"
                                width="{{ $categoryDimensions['width'] }}"
                                height="{{ $categoryDimensions['height'] }}"
                                loading="lazy"
                                class="h-full w-full object-cover transition-transform duration-350 ease-smooth group-hover:scale-105 motion-reduce:transition-none"
                            />
                        @else
                            {{-- No image uploaded for this category - the shared
                                 on-brand placeholder, not a bare icon. --}}
                            <img
                                src="{{ $categoryPlaceholder['src'] }}"
                                alt="{{ __('home.category_image_alt', ['name' => $category->name]) }}"
                                width="{{ $categoryPlaceholder['width'] }}"
                                height="{{ $categoryPlaceholder['height'] }}"
                                loading="lazy"
                                class="h-full w-full object-cover"
                            >
                        @endif
                    </div>
                    <p class="mt-3 text-sm font-medium text-ink">{{ $category->name }}</p>
                </a>
            @endforeach
        </div>
    </section>

    @isset($featuredProducts)
        {{-- ============================================================
             Featured products
        ============================================================ --}}
        <section class="container py-16 md:py-20">
            <h2 class="text-center text-2xl text-ink md:text-3xl">{{ __('home.featured_heading') }}</h2>

            <div class="mt-10 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                @foreach ($featuredProducts as $product)
                    <x-product-card
                        :name="$product['name']"
                        :price="$product['price']"
                        :original-price="$product['originalPrice']"
                        :image="$product['image']"
                        :image-srcset="$product['imageSrcset']"
                        :image-alt="$product['imageAlt']"
                        :image-width="$product['imageWidth']"
                        :image-height="$product['imageHeight']"
                        :discount-percent="$product['discountPercent']"
                        :colors="$product['colors']"
                        :href="$product['href']"
                        :is-new="$product['isNew']"
                        data-product-id="{{ $product['productId'] }}"
                    />
                @endforeach
            </div>
        </section>
    @endisset

    @isset($midBanner)
        {{-- ============================================================
             Mid banner
        ============================================================ --}}
        <section class="container pb-16 md:pb-20">
            @if ($midBanner->link)
                <a href="{{ route('front.banner.click', $midBanner) }}" class="block overflow-hidden rounded-xl">
                    <x-ui.responsive-image
                        :path="$midBanner->image"
                        sizes="100vw"
                        alt="{{ $midBanner->alt }}"
                        width="{{ $midFooterDimensions['width'] }}"
                        height="{{ $midFooterDimensions['height'] }}"
                        loading="lazy"
                        class="aspect-16/5 w-full object-cover"
                    />
                </a>
            @else
                <div class="overflow-hidden rounded-xl">
                    <x-ui.responsive-image
                        :path="$midBanner->image"
                        sizes="100vw"
                        alt="{{ $midBanner->alt }}"
                        width="{{ $midFooterDimensions['width'] }}"
                        height="{{ $midFooterDimensions['height'] }}"
                        loading="lazy"
                        class="aspect-16/5 w-full object-cover"
                    />
                </div>
            @endif
        </section>
    @endisset

    @isset($newProducts)
        {{-- ============================================================
             New arrivals
        ============================================================ --}}
        <section class="container py-16 md:py-20">
            <h2 class="text-center text-2xl text-ink md:text-3xl">{{ __('home.new_heading') }}</h2>

            <div class="mt-10 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                @foreach ($newProducts as $product)
                    <x-product-card
                        :name="$product['name']"
                        :price="$product['price']"
                        :original-price="$product['originalPrice']"
                        :image="$product['image']"
                        :image-srcset="$product['imageSrcset']"
                        :image-alt="$product['imageAlt']"
                        :image-width="$product['imageWidth']"
                        :image-height="$product['imageHeight']"
                        :discount-percent="$product['discountPercent']"
                        :colors="$product['colors']"
                        :href="$product['href']"
                        :is-new="$product['isNew']"
                        data-product-id="{{ $product['productId'] }}"
                    />
                @endforeach
            </div>
        </section>
    @endisset

    @isset($posts)
        {{-- ============================================================
             Blog excerpts
        ============================================================ --}}
        <section class="container py-16 md:py-20">
            <h2 class="text-center text-2xl text-ink md:text-3xl">{{ __('home.blog_heading') }}</h2>

            <div class="mt-10 grid grid-cols-1 gap-6 sm:grid-cols-3">
                @foreach ($posts as $post)
                    <a href="#" data-post-id="{{ $post->id }}" data-post-slug="{{ $post->slug }}" class="group block">
                        {{-- TODO(4.3): real post route once a Front blog controller exists. --}}
                        <div class="aspect-16/10 w-full overflow-hidden rounded-xl bg-surface">
                            @if ($post->featured_image)
                                <x-ui.responsive-image
                                    :path="$post->featured_image"
                                    sizes="(min-width: 640px) 33vw, 100vw"
                                    alt="{{ $post->title }}"
                                    width="{{ $postDimensions['width'] }}"
                                    height="{{ $postDimensions['height'] }}"
                                    loading="lazy"
                                    class="h-full w-full object-cover transition-transform duration-350 ease-smooth group-hover:scale-105 motion-reduce:transition-none"
                                />
                            @else
                                <img
                                    src="{{ $postPlaceholder['src'] }}"
                                    alt="{{ $post->title }}"
                                    width="{{ $postPlaceholder['width'] }}"
                                    height="{{ $postPlaceholder['height'] }}"
                                    loading="lazy"
                                    class="h-full w-full object-cover"
                                >
                            @endif
                        </div>

                        <h3 class="mt-4 text-lg font-semibold text-ink">{{ $post->title }}</h3>
                        @if ($post->excerpt)
                            <p class="mt-1 line-clamp-2 text-sm text-muted">{{ $post->excerpt }}</p>
                        @endif
                        <span class="mt-2 inline-block text-sm font-medium text-primary">{{ __('home.read_more') }}</span>
                    </a>
                @endforeach
            </div>
        </section>
    @endisset

    @isset($footerBanner)
        {{-- ============================================================
             Footer banner
        ============================================================ --}}
        <section class="container pb-16 md:pb-20">
            @if ($footerBanner->link)
                <a href="{{ route('front.banner.click', $footerBanner) }}" class="block overflow-hidden rounded-xl">
                    <x-ui.responsive-image
                        :path="$footerBanner->image"
                        sizes="100vw"
                        alt="{{ $footerBanner->alt }}"
                        width="{{ $midFooterDimensions['width'] }}"
                        height="{{ $midFooterDimensions['height'] }}"
                        loading="lazy"
                        class="aspect-16/5 w-full object-cover"
                    />
                </a>
            @else
                <div class="overflow-hidden rounded-xl">
                    <x-ui.responsive-image
                        :path="$footerBanner->image"
                        sizes="100vw"
                        alt="{{ $footerBanner->alt }}"
                        width="{{ $midFooterDimensions['width'] }}"
                        height="{{ $midFooterDimensions['height'] }}"
                        loading="lazy"
                        class="aspect-16/5 w-full object-cover"
                    />
                </div>
            @endif
        </section>
    @endisset

@endsection
