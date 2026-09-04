@extends('layouts.admin')

@php
    $product = $review->product;
    $productName = $product?->translate(app()->getLocale())?->name;
    $primaryImage = $product?->primaryImage();
@endphp

@section('content')
    <x-admin.page
        :title="__('admin.reviews.show_title')"
        :breadcrumbs="[
            ['label' => __('admin.layout.breadcrumb_home'), 'href' => route('admin.dashboard')],
            ['label' => __('admin.reviews.title'), 'href' => route('admin.reviews.index')],
            ['label' => __('admin.reviews.show_title')],
        ]"
    >
        <div class="grid max-w-4xl gap-6">
            <x-admin.section :title="__('admin.reviews.section_review')">
                <div class="flex items-center justify-between">
                    <span class="text-lg" dir="ltr">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</span>
                    @if ($review->is_verified_purchase)
                        <span class="rounded-full bg-success px-2.5 py-1 text-xs font-medium text-success-foreground">{{ __('admin.reviews.badge_verified') }}</span>
                    @endif
                </div>

                @if ($review->title)
                    <p class="mt-3 font-medium text-ink">{{ $review->title }}</p>
                @endif

                <p class="mt-1 whitespace-pre-line text-sm text-ink">{{ $review->comment }}</p>

                @if (! empty($review->images))
                    <div class="mt-3 flex flex-wrap gap-2">
                        @foreach ($review->images as $imagePath)
                            <img
                                src="{{ e($imagePath) }}"
                                alt=""
                                loading="lazy"
                                width="96"
                                height="96"
                                style="width:6rem;height:6rem;aspect-ratio:1/1"
                                class="rounded-lg border border-line object-cover"
                                onerror="this.onerror=null;this.src='';this.classList.add('bg-surface');"
                            >
                        @endforeach
                    </div>
                @endif

                <p class="mt-3 text-xs text-muted">{{ $review->created_at?->translatedFormat('Y-m-d H:i') }}</p>
            </x-admin.section>

            <x-admin.section :title="__('admin.reviews.section_customer')">
                <p class="text-sm text-ink">{{ $review->user?->name ?? '—' }}</p>
            </x-admin.section>

            <x-admin.section :title="__('admin.reviews.section_product')">
                <div class="flex items-center gap-3">
                    @if ($primaryImage)
                        <img
                            src="{{ Illuminate\Support\Facades\Storage::disk(config('filesystems.default'))->url($primaryImage->path) }}"
                            alt=""
                            loading="lazy"
                            width="{{ $primaryImage->width }}"
                            height="{{ $primaryImage->height }}"
                            style="width:3.5rem;height:3.5rem;aspect-ratio:{{ $primaryImage->width }}/{{ $primaryImage->height }}"
                            class="rounded-lg border border-line object-cover"
                        >
                    @endif
                    <a href="{{ route('admin.products.edit', $review->product_id) }}" class="text-sm text-primary hover:underline">
                        {{ $productName ?: '—' }}
                    </a>
                </div>
            </x-admin.section>

            @if ($review->orderItem?->order)
                <x-admin.section :title="__('admin.reviews.section_order')">
                    <a href="{{ route('admin.orders.show', $review->orderItem->order_id) }}" class="text-sm text-primary hover:underline">
                        {{ $review->orderItem->order->order_number }}
                    </a>
                </x-admin.section>
            @endif

            <x-admin.section :title="__('admin.reviews.section_helpful')">
                <p class="text-sm text-ink">{{ $review->helpful_count }}</p>
            </x-admin.section>

            <x-admin.section :title="__('admin.reviews.section_status')">
                <div class="flex items-center gap-3">
                    <span class="text-sm text-ink">{{ $review->status->label() }}</span>

                    @if (auth('admin')->user()?->can('reviews.update'))
                        <div class="flex gap-2">
                            @if ($review->status !== \App\Enums\ReviewStatus::Approved)
                                <form method="POST" action="{{ route('admin.reviews.status', ['id' => $review->id, 'status' => 'approved']) }}">
                                    @csrf
                                    <x-ui.button type="submit" size="sm">{{ __('admin.reviews.action_approve') }}</x-ui.button>
                                </form>
                            @endif

                            @if ($review->status !== \App\Enums\ReviewStatus::Rejected)
                                <form method="POST" action="{{ route('admin.reviews.status', ['id' => $review->id, 'status' => 'rejected']) }}">
                                    @csrf
                                    <x-ui.button type="submit" variant="outline" size="sm">{{ __('admin.reviews.action_reject') }}</x-ui.button>
                                </form>
                            @endif
                        </div>
                    @endif
                </div>
            </x-admin.section>

            <x-admin.section :title="__('admin.reviews.section_reply')">
                @if ($review->admin_reply)
                    <p class="text-sm text-ink">{{ $review->admin_reply }}</p>
                    <p class="mt-1 text-xs text-muted">
                        {{ __('admin.reviews.replied_by', ['name' => $review->repliedBy?->name ?? '—', 'date' => $review->replied_at?->translatedFormat('Y-m-d H:i')]) }}
                    </p>
                @else
                    <p class="text-sm text-muted">{{ __('admin.reviews.reply_none') }}</p>
                @endif

                @if (auth('admin')->user()?->can('reviews.update'))
                    <x-admin.form :action="route('admin.reviews.reply', $review->id)" class="mt-4 space-y-3">
                        <x-form.textarea
                            name="admin_reply"
                            :label="__('admin.reviews.field_reply')"
                            :value="old('admin_reply', $review->admin_reply)"
                            :error="$errors->first('admin_reply')"
                        />
                        <div class="flex items-center gap-2">
                            <x-ui.button type="submit" size="sm">{{ __('admin.table.save') }}</x-ui.button>
                        </div>
                    </x-admin.form>

                    @if ($review->admin_reply)
                        <form method="POST" action="{{ route('admin.reviews.reply.destroy', $review->id) }}" class="mt-2">
                            @csrf
                            @method('DELETE')
                            <x-ui.button type="submit" variant="outline" size="sm">{{ __('admin.reviews.action_delete_reply') }}</x-ui.button>
                        </form>
                    @endif
                @endif
            </x-admin.section>
        </div>

        <div class="mt-6">
            <x-ui.button variant="outline" :href="route('admin.reviews.index')">{{ __('admin.table.back_to_list') }}</x-ui.button>
        </div>
    </x-admin.page>
@endsection
