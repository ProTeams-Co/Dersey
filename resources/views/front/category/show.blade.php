@extends('layouts.app')

@php
    $currentSort = request('sort', 'newest');
@endphp

@section('content')

    <div class="container py-10">
        <x-ui.breadcrumb :items="$breadcrumb" class="mb-6" />

        <h1 class="text-2xl font-semibold text-ink md:text-3xl">{{ $category->name }}</h1>

        @if ($category->description)
            <p class="mt-2 max-w-2xl text-sm text-muted">{{ $category->description }}</p>
        @endif

        <p class="mt-4 text-sm text-muted">{{ trans_choice('category.results_count', $products->total(), ['count' => $products->total()]) }}</p>

        {{--
            ONE form for the whole page (filters + sort), not two - every
            control here is a GET input under the same submit, so nothing
            needs to be re-echoed as hidden fields to survive a different
            control's submission (CLAUDE.md's rule: filters via query
            string, not POST/Ajax - this is what makes every combination a
            plain, bookmarkable URL).
        --}}
        <form method="GET" data-module="catalog-filters" class="mt-8 grid grid-cols-1 gap-8 lg:grid-cols-[260px_1fr]">
            <aside class="space-y-6">
                <div>
                    <h2 class="text-sm font-semibold text-ink">{{ __('category.price_range_heading') }}</h2>
                    <div class="mt-3 flex items-center gap-2">
                        <x-form.input type="number" min="0" name="price_min" :value="request('price_min')" placeholder="{{ __('category.price_from') }}" />
                        <x-form.input type="number" min="0" name="price_max" :value="request('price_max')" placeholder="{{ __('category.price_to') }}" />
                    </div>
                    <x-ui.button type="submit" size="sm" variant="outline" class="mt-3">{{ __('category.apply_price') }}</x-ui.button>
                </div>

                @if ($brands->isNotEmpty())
                    <div>
                        <h2 class="text-sm font-semibold text-ink">{{ __('category.brand_heading') }}</h2>
                        <div class="mt-3 space-y-2">
                            @foreach ($brands as $brand)
                                <x-form.checkbox
                                    name="brand[]"
                                    value="{{ $brand->id }}"
                                    :checked="in_array((string) $brand->id, (array) request('brand', []), true)"
                                    :label="$brand->name"
                                    data-auto-submit
                                />
                            @endforeach
                        </div>
                    </div>
                @endif

                @foreach ($attributeFacets->groupBy('attribute_id') as $attributeId => $values)
                    @php $attribute = $values->first()->attribute; @endphp
                    <div>
                        <h2 class="text-sm font-semibold text-ink">{{ $attribute->name }}</h2>
                        <div class="mt-3 space-y-2">
                            @foreach ($values as $value)
                                <x-form.checkbox
                                    name="attr[{{ $attributeId }}][]"
                                    value="{{ $value->id }}"
                                    :checked="in_array((string) $value->id, (array) request('attr.'.$attributeId, []), true)"
                                    :label="$value->value"
                                    data-auto-submit
                                />
                            @endforeach
                        </div>
                    </div>
                @endforeach

                <div>
                    <h2 class="text-sm font-semibold text-ink">{{ __('category.availability_heading') }}</h2>
                    <div class="mt-3">
                        <x-form.checkbox
                            name="in_stock"
                            value="1"
                            :checked="request()->boolean('in_stock')"
                            :label="__('category.in_stock_only')"
                            data-auto-submit
                        />
                    </div>
                </div>

                <a href="{{ url()->current() }}" class="inline-block text-sm text-muted underline transition-colors duration-150 ease-smooth hover:text-ink motion-reduce:transition-none">
                    {{ __('category.clear_filters') }}
                </a>
            </aside>

            <div>
                <div class="flex items-center justify-end">
                    <x-form.select
                        name="sort"
                        :value="$currentSort"
                        :options="[
                            'newest' => __('category.sort_newest'),
                            'price_asc' => __('category.sort_price_asc'),
                            'price_desc' => __('category.sort_price_desc'),
                            'best_selling' => __('category.sort_best_selling'),
                        ]"
                        aria-label="{{ __('category.sort_label') }}"
                        data-auto-submit
                        class="max-w-56"
                    />
                </div>

                @if ($products->isEmpty())
                    <x-ui.empty-state
                        :title="__('category.empty_title')"
                        :description="__('category.empty_description')"
                        class="mt-10"
                    />
                @else
                    <div class="mt-6 grid grid-cols-2 gap-4 sm:grid-cols-3 xl:grid-cols-4">
                        @foreach ($products as $product)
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
                                :eager="$loop->index < 4"
                                data-product-id="{{ $product['productId'] }}"
                            />
                        @endforeach
                    </div>
                @endif
            </div>
        </form>

        @if ($products->isNotEmpty() && $products->lastPage() > 1)
            <x-ui.pagination
                :current-page="$products->currentPage()"
                :total-pages="$products->lastPage()"
                :base-url="url()->current().'?'.http_build_query(request()->except('page'))"
                class="mt-10"
            />
        @endif
    </div>

    <script type="application/ld+json">{!! json_encode($schemaMarkup, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>

@endsection

@push('head')
    @if ($seoMeta->description)
        <meta name="description" content="{{ $seoMeta->description }}">
    @endif
@endpush
