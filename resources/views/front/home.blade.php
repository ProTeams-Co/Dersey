@extends('layouts.app')

@php
    // Fixed per-placement dimensions, not stored columns - banners.image/
    // categories.image have none (CLAUDE.md §19, Batch 3.5-B decision 2:
    // aspect-ratio comes from each placement's own design, not the
    // uploaded image's real size). Chosen once here so every <img> for
    // these fields still carries real width/height attributes.
    $heroDimensions = ['width' => 1600, 'height' => 640];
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

    {{-- ============================================================
         Page loader — shown only until the page finishes loading, then
         fades out and removes itself (see the script below). Class
         toggling only, never inline styles: the fade is opacity-100 ->
         opacity-0, both real Tailwind utilities, not .css(). Restored
         from welcome.blade.php (Batch 1.x) - lost when Batch 4.2 replaced
         welcome.blade.php as the real homepage with front/home.blade.php,
         which didn't carry this section over.
    ============================================================ --}}
    <div
        id="page-loader"
        aria-hidden="true"
        class="fixed inset-0 z-toast flex items-center justify-center bg-canvas opacity-100 transition-opacity duration-350 ease-smooth motion-reduce:transition-none"
    >
        {{--
            Inlined, not <img src="...">, on purpose: the shine has to be
            confined to the letter shapes themselves, not a rectangle
            sweeping over the logo's bounding box. The only robust way to do
            that is to make the shine the path's own fill — a gradient with
            a bright stop swept across via native SVG <animateTransform>
            (not CSS @keyframes, not a JS-driven class toggle). The gradient
            stops are set via Tailwind's arbitrary-property syntax
            ([stop-color:var(--color-primary)]) referencing the existing
            token, not a new hex value.

            Starts fully static (every stop the same color, animation not
            started) so there's no flash of motion before JS decides
            whether prefers-reduced-motion allows it to run at all.
        --}}
        <svg viewBox="0 0 1078 689" width="220" height="141" class="h-24 w-auto" xmlns="http://www.w3.org/2000/svg">
            <defs>
                {{--
                    Diagonal (bottom-start to top-end, not straight
                    horizontal) — x1/y1/x2/y2 set the gradient's fixed
                    angle; translating it along x only (below) still sweeps
                    that angled band across, the same technique CSS diagonal
                    shine effects use via animated background-position.

                    Two values only, not three — with repeatCount, SMIL
                    restarts from the FIRST value on every repeat rather
                    than reversing, so this sweeps one-way and snaps back
                    instantly, never ping-pongs back and forth.
                --}}
                <linearGradient id="loader-shine-gradient" x1="0%" y1="100%" x2="100%" y2="0%">
                    <stop offset="0%" class="[stop-color:var(--color-primary)]" />
                    <stop offset="40%" class="[stop-color:var(--color-primary)]" />
                    <stop id="loader-shine-highlight" offset="50%" class="[stop-color:var(--color-primary)]" />
                    <stop offset="60%" class="[stop-color:var(--color-primary)]" />
                    <stop offset="100%" class="[stop-color:var(--color-primary)]" />
                    <animateTransform
                        id="loader-shine-anim"
                        attributeName="gradientTransform"
                        type="translate"
                        values="-1 0; 1.3 0"
                        dur="1.6s"
                        begin="indefinite"
                        repeatCount="indefinite"
                    />
                </linearGradient>
            </defs>
            <path d="M166.116 -8.10623e-06C210.143 -8.10623e-06 245.025 13.716 270.764 41.148C296.841 68.58 309.88 105.833 309.88 152.908C309.88 181.356 302.937 210.651 289.052 240.792C275.167 270.595 256.709 297.688 233.68 322.072C210.651 346.456 182.541 366.437 149.352 382.016C116.163 397.595 81.788 405.384 46.228 405.384C39.4547 405.384 32.8507 405.045 26.416 404.368C19.9813 404.029 15.4093 403.691 12.7 403.352L8.128 402.336C2.70933 400.981 -2.95043e-06 398.272 -2.95043e-06 394.208L1.524 389.128C4.91066 381 9.82133 369.824 16.256 355.6C22.352 341.376 36.7453 313.436 59.436 271.78C82.4653 230.124 107.019 189.823 133.096 150.876C157.48 114.3 176.784 88.9 191.008 74.676C195.749 69.596 199.644 67.056 202.692 67.056C205.063 67.056 206.248 69.088 206.248 73.152C206.248 75.8613 206.079 77.5547 205.74 78.232C202.692 91.44 191.855 116.332 173.228 152.908C111.591 261.959 72.9827 337.82 57.404 380.492C57.0653 381.508 56.896 382.693 56.896 384.048C56.896 387.435 58.2507 389.297 60.96 389.636C62.992 389.975 66.04 390.144 70.104 390.144C99.9067 390.144 130.556 375.751 162.052 346.964C193.887 318.177 220.133 282.279 240.792 239.268C261.451 195.919 271.78 154.771 271.78 115.824C271.78 87.376 263.652 63.6693 247.396 44.704C231.14 25.4 209.127 15.748 181.356 15.748C167.132 15.748 155.279 19.6427 145.796 27.432C136.652 35.2213 132.08 46.5667 132.08 61.468C132.08 73.3213 135.636 85.5133 142.748 98.044C143.425 100.076 143.764 102.108 143.764 104.14C143.764 106.849 142.748 108.204 140.716 108.204C139.7 108.204 138.176 107.696 136.144 106.68C128.355 102.616 119.719 94.1493 110.236 81.28C100.753 68.4107 96.012 55.0333 96.012 41.148C96.012 30.3107 100.076 21.6747 108.204 15.24C116.332 8.80534 125.137 4.74134 134.62 3.04801C144.103 1.016 154.601 -8.10623e-06 166.116 -8.10623e-06ZM403.709 220.98C407.773 212.513 409.805 205.063 409.805 198.628C409.805 193.209 408.112 190.5 404.725 190.5C402.693 190.5 400.323 191.177 397.613 192.532C395.243 193.548 393.38 194.733 392.025 196.088L389.485 198.12C378.987 207.264 365.779 224.028 349.861 248.412C334.283 272.457 326.493 287.867 326.493 294.64C326.493 295.995 326.832 296.672 327.509 296.672C329.541 296.672 333.944 294.979 340.717 291.592C347.829 288.205 357.82 280.247 370.689 267.716C383.897 255.185 394.904 239.607 403.709 220.98ZM380.849 337.312C398.799 320.717 424.537 293.285 458.065 255.016C459.081 254 459.928 253.492 460.605 253.492C461.283 253.492 461.621 254.169 461.621 255.524C461.621 261.959 459.081 268.224 454.001 274.32C428.94 302.091 406.757 325.289 387.453 343.916C373.229 358.14 356.296 371.856 336.653 385.064C317.011 397.933 300.755 404.368 287.885 404.368C272.307 404.368 264.517 393.531 264.517 371.856C264.517 335.957 277.725 298.365 304.141 259.08C330.896 219.795 361.715 193.209 396.597 179.324C411.16 173.228 424.368 170.18 436.221 170.18C449.429 170.18 456.033 175.429 456.033 185.928C456.033 205.571 442.148 228.092 414.377 253.492C386.607 278.892 355.449 298.196 320.905 311.404C319.551 311.743 318.365 312.928 317.349 314.96C312.269 328.845 309.729 341.207 309.729 352.044C309.729 364.236 314.301 370.332 323.445 370.332C338.008 370.332 357.143 359.325 380.849 337.312ZM537.369 288.036C534.659 288.036 533.305 287.02 533.305 284.988C533.305 283.972 533.813 282.617 534.829 280.924C554.81 249.767 564.801 228.431 564.801 216.916C564.801 213.868 563.615 212.344 561.245 212.344C551.085 212.344 527.209 235.373 489.617 281.432C478.441 295.656 467.942 310.388 458.121 325.628C448.638 340.868 442.034 352.552 438.309 360.68L432.213 372.364C428.149 380.492 421.883 387.943 413.417 394.716C404.95 401.828 396.145 405.384 387.001 405.384C382.259 405.384 379.889 404.199 379.889 401.828C379.889 399.796 381.413 395.563 384.461 389.128C387.17 382.693 390.557 375.581 394.621 367.792C398.685 360.003 402.749 352.383 406.813 344.932C410.877 337.481 414.263 331.216 416.973 326.136L421.545 318.516L474.885 225.552C495.543 186.605 517.218 167.132 539.909 167.132C542.957 167.132 544.481 168.317 544.481 170.688C544.481 173.736 537.03 186.436 522.129 208.788C507.566 230.801 499.099 244.856 496.729 250.952C496.051 252.984 495.713 254.169 495.713 254.508C495.713 255.185 496.051 255.524 496.729 255.524C497.406 255.524 498.591 254.677 500.285 252.984C525.685 224.197 552.609 198.628 581.057 176.276C582.75 174.583 586.475 172.212 592.233 169.164C597.99 165.777 603.07 164.084 607.473 164.084C613.907 164.084 617.125 169.672 617.125 180.848C617.125 193.04 613.061 207.603 604.933 224.536C596.805 241.469 585.798 256.371 571.913 269.24L569.881 271.272C568.526 272.288 567.002 273.473 565.309 274.828C563.954 275.844 562.091 277.199 559.721 278.892C557.35 280.585 554.979 282.109 552.609 283.464C550.238 284.48 547.698 285.496 544.989 286.512C542.279 287.528 539.739 288.036 537.369 288.036ZM678.081 335.28C671.985 351.875 662.333 365.929 649.125 377.444C635.917 388.62 623.555 396.24 612.041 400.304C600.865 404.368 590.705 406.4 581.561 406.4C556.838 406.4 544.477 396.748 544.477 377.444C544.477 357.801 555.314 340.021 576.989 324.104C587.149 316.653 598.155 311.743 610.009 309.372C611.702 309.372 612.549 310.049 612.549 311.404C612.549 312.081 612.21 312.759 611.533 313.436C603.066 319.871 594.938 329.861 587.149 343.408C579.698 356.955 575.973 368.808 575.973 378.968C575.973 389.128 580.206 394.208 588.673 394.208C595.446 394.208 602.05 391.499 608.485 386.08C615.258 380.323 620.338 374.565 623.725 368.808L628.805 360.68C635.578 349.843 641.166 332.571 645.569 308.864C650.31 285.157 653.358 264.16 654.713 245.872L656.237 218.44C656.237 215.731 655.729 214.376 654.713 214.376L652.681 215.392L602.389 274.32C598.663 278.723 596.123 280.924 594.769 280.924C593.075 280.924 592.229 279.739 592.229 277.368C592.229 272.965 593.414 269.579 595.785 267.208L600.357 261.62C638.965 218.271 660.978 192.024 666.397 182.88C671.477 175.091 678.927 168.317 688.749 162.56C698.231 157.141 709.407 154.432 722.277 154.432C725.663 154.432 727.357 155.787 727.357 158.496C727.357 160.189 726.002 161.713 723.293 163.068C722.277 163.407 720.922 164.253 719.229 165.608C717.874 166.624 715.165 169.333 711.101 173.736C707.375 178.139 703.989 183.219 700.941 188.976C697.893 194.733 695.183 202.861 692.813 213.36C690.442 223.52 689.257 234.865 689.257 247.396C689.257 286.343 685.531 315.637 678.081 335.28ZM836.799 220.98C840.863 212.513 842.895 205.063 842.895 198.628C842.895 193.209 841.202 190.5 837.815 190.5C835.783 190.5 833.412 191.177 830.703 192.532C828.332 193.548 826.47 194.733 825.115 196.088L822.575 198.12C812.076 207.264 798.868 224.028 782.951 248.412C767.372 272.457 759.583 287.867 759.583 294.64C759.583 295.995 759.922 296.672 760.599 296.672C762.631 296.672 767.034 294.979 773.807 291.592C780.919 288.205 790.91 280.247 803.779 267.716C816.987 255.185 827.994 239.607 836.799 220.98ZM813.939 337.312C831.888 320.717 857.627 293.285 891.155 255.016C892.171 254 893.018 253.492 893.695 253.492C894.372 253.492 894.711 254.169 894.711 255.524C894.711 261.959 892.171 268.224 887.091 274.32C862.03 302.091 839.847 325.289 820.543 343.916C806.319 358.14 789.386 371.856 769.743 385.064C750.1 397.933 733.844 404.368 720.975 404.368C705.396 404.368 697.607 393.531 697.607 371.856C697.607 335.957 710.815 298.365 737.231 259.08C763.986 219.795 794.804 193.209 829.687 179.324C844.25 173.228 857.458 170.18 869.311 170.18C882.519 170.18 889.123 175.429 889.123 185.928C889.123 205.571 875.238 228.092 847.467 253.492C819.696 278.892 788.539 298.196 753.995 311.404C752.64 311.743 751.455 312.928 750.439 314.96C745.359 328.845 742.819 341.207 742.819 352.044C742.819 364.236 747.391 370.332 756.535 370.332C771.098 370.332 790.232 359.325 813.939 337.312ZM952.171 321.056L973.507 279.4C973.507 278.384 973.168 277.876 972.491 277.876C971.813 277.876 970.967 278.384 969.951 279.4C957.42 293.963 944.212 308.356 930.327 322.58C916.441 336.465 905.773 346.795 898.323 353.568L887.147 363.728C861.747 387.773 843.797 399.796 833.299 399.796C828.557 399.796 826.187 396.748 826.187 390.652C826.187 383.879 828.896 373.719 834.315 360.172C839.733 346.287 845.152 334.264 850.571 324.104L858.699 308.356C887.147 255.185 908.144 219.625 921.691 201.676C928.464 192.871 936.761 185.589 946.583 179.832C956.404 173.736 964.024 170.688 969.443 170.688C972.829 170.688 974.523 171.873 974.523 174.244C974.523 175.599 973.845 177.461 972.491 179.832C971.813 181.187 964.871 192.532 951.663 213.868C938.455 234.865 927.787 252.984 919.659 268.224C897.307 309.203 886.131 332.74 886.131 338.836C886.131 341.207 887.147 342.392 889.179 342.392C892.227 342.392 897.476 339.344 904.927 333.248C926.94 314.283 951.155 288.713 977.571 256.54C992.133 240.961 1007.37 220.641 1023.29 195.58C1027.69 188.807 1034.13 183.049 1042.59 178.308C1051.4 173.228 1059.36 170.688 1066.47 170.688C1069.52 170.688 1071.04 172.043 1071.04 174.752L1066.98 184.404C1062.24 192.871 1051.57 211.497 1034.97 240.284C1018.72 268.732 1009.57 284.819 1007.54 288.544C1004.83 293.624 998.568 304.631 988.747 321.564C979.264 338.159 972.491 350.012 968.427 357.124C989.763 339.852 1007.37 324.951 1021.26 312.42C1036.16 296.841 1053.6 277.707 1073.58 255.016C1074.6 254 1075.45 253.492 1076.12 253.492C1076.8 253.492 1077.14 254.169 1077.14 255.524C1077.14 261.959 1074.6 268.224 1069.52 274.32C1054.62 290.576 1041.75 304.461 1030.91 315.976C1016.69 330.877 991.287 352.552 954.711 381L941.503 405.384C876.14 525.611 831.097 603.843 806.375 640.08C804.004 643.805 800.956 648.208 797.231 653.288C793.505 658.707 787.409 665.819 778.943 674.624C770.476 683.768 763.703 688.34 758.623 688.34C750.495 688.34 746.431 676.656 746.431 653.288C746.431 618.744 758.792 581.152 783.515 540.512C810.269 496.824 851.587 451.951 907.467 405.892C918.643 385.572 933.544 357.293 952.171 321.056ZM796.215 539.496C793.505 543.56 790.288 548.809 786.563 555.244C782.837 562.017 777.757 573.363 771.323 589.28C764.888 605.536 761.671 619.083 761.671 629.92C761.671 635.677 762.687 638.556 764.719 638.556C766.412 638.556 768.952 636.863 772.339 633.476C775.725 630.428 778.604 627.211 780.975 623.824L784.531 618.744C818.059 566.251 854.465 503.597 893.751 430.784C849.724 469.392 817.212 505.629 796.215 539.496Z" class="[fill:url(#loader-shine-gradient)]" />
        </svg>
    </div>

    @isset($heroBanner)
        {{-- ============================================================
             Hero
        ============================================================ --}}
        <section class="relative overflow-hidden bg-surface">
            <picture>
                @if ($heroBanner->image_mobile)
                    <source media="(max-width: 767px)" srcset="{{ $imageVariants->srcset('public', $heroBanner->image_mobile) ?? $imageVariants->url('public', $heroBanner->image_mobile) }}" sizes="100vw">
                @endif
                <x-ui.responsive-image
                    :path="$heroBanner->image"
                    sizes="100vw"
                    alt="{{ $heroBanner->alt }}"
                    fetchpriority="high"
                    width="{{ $heroDimensions['width'] }}"
                    height="{{ $heroDimensions['height'] }}"
                    class="aspect-21/9 w-full object-cover md:aspect-[21/8]"
                />
            </picture>

            @if ($heroBanner->title || $heroBanner->subtitle || $heroBanner->button_text)
                <div class="absolute inset-0 flex items-center bg-linear-to-t from-neutral-950/50 via-transparent to-transparent">
                    <div class="container">
                        <div class="max-w-lg">
                            @if ($heroBanner->title)
                                <h1 class="text-3xl font-semibold text-white md:text-5xl">{{ $heroBanner->title }}</h1>
                            @endif

                            @if ($heroBanner->subtitle)
                                <p class="mt-3 text-base text-white/90 md:text-lg">{{ $heroBanner->subtitle }}</p>
                            @endif

                            @if ($heroBanner->button_text && $heroBanner->link)
                                <x-ui.button
                                    :href="route('front.banner.click', $heroBanner)"
                                    size="lg"
                                    class="mt-6"
                                >
                                    {{ $heroBanner->button_text }}
                                </x-ui.button>
                            @endif
                        </div>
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

@push('scripts')
    {{-- type="module" — see components/developer-modal.blade.php for why a
         plain script here would run before app.js has set window.$. --}}
    <script type="module">
        (function () {
            var MINIMUM_VISIBLE_MS = 2000;
            var navigationStart = Date.now();

            // The gradient starts fully static (every stop the same color,
            // <animateTransform> not started) — only switch the middle stop
            // to the highlight color and start the sweep if motion is
            // actually allowed, so there's never a flash of animation a
            // reduced-motion user didn't ask for.
            if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                $('#loader-shine-highlight')
                    .removeClass('[stop-color:var(--color-primary)]')
                    .addClass('[stop-color:var(--color-white)]');

                var animEl = document.getElementById('loader-shine-anim');
                if (animEl && typeof animEl.beginElement === 'function') {
                    animEl.beginElement();
                }
            }

            $(window).on('load', function () {
                var elapsed = Date.now() - navigationStart;
                var remaining = Math.max(0, MINIMUM_VISIBLE_MS - elapsed);

                setTimeout(function () {
                    var $loader = $('#page-loader');

                    $loader.removeClass('opacity-100').addClass('opacity-0');

                    // Matches duration-350 on #page-loader — motion-reduce:
                    // transition-none already makes that change instant for
                    // reduced-motion users, so this delay just gives the
                    // fade time to finish before the element is removed.
                    setTimeout(function () {
                        $loader.remove();
                    }, 350);
                }, remaining);
            });
        })();
    </script>
@endpush
