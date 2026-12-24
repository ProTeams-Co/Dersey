{{-- One page of reviews. Rendered by the product page (page 1) and by
     ProductReviewsController (the rest). A reviewer can be null: soft-deleted
     users are left out of the relation. --}}
@foreach ($reviews as $review)
    <div data-review class="pt-6 first:pt-0 focus:outline-none">
        <div class="flex items-center gap-3">
            <x-ui.rating :value="$review->rating" size="sm" />
            @if ($review->is_verified_purchase)
                <x-ui.badge variant="success" size="sm">{{ __('product.verified_purchase') }}</x-ui.badge>
            @endif
        </div>

        @if ($review->title)
            <p class="mt-2 font-medium text-ink">{{ $review->title }}</p>
        @endif

        <p class="mt-1 text-sm text-muted">{{ $review->comment }}</p>
        <p class="mt-2 text-xs text-muted">{{ $review->user?->name }}</p>

        @if ($review->admin_reply)
            <div class="mt-3 rounded-lg bg-surface p-3">
                <p class="text-xs font-medium text-ink">{{ __('product.admin_reply_label') }}</p>
                <p class="mt-1 text-sm text-muted">{{ $review->admin_reply }}</p>
            </div>
        @endif
    </div>
@endforeach
