<?php

namespace App\Support\Admin\Tables;

use App\Enums\ReviewStatus;
use App\Models\Product;
use App\Models\Review;
use App\Support\Admin\AdminTable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/**
 * Batch 3.5-C2 - rating/verified/has_reply all use invented `type` strings
 * (not 'select'/'boolean') so AdminTable::applyFilters()'s generic engine
 * never touches them (falls to its own `default => null`) - the exact
 * lesson from Batch 3.5-C1's PostsTable tag-filter bug (a recognized type
 * with no real matching column double-applies a broken WHERE on top of the
 * manual one). rating and is_verified_purchase/admin_reply are all real
 * columns, but none of them map cleanly onto the generic engine's plain
 * column-equality assumption here (rating needs no special handling
 * really, but is grouped with the other two for one consistent, obviously-
 * safe convention rather than one being an exception).
 */
class ReviewsTable extends AdminTable
{
    public function columns(): array
    {
        return [
            [
                'key' => 'product',
                'label' => 'admin.reviews.column_product',
                'format' => fn (Review $review) => $this->productCell($review),
            ],
            [
                'key' => 'user',
                'label' => 'admin.reviews.column_customer',
                'format' => fn (Review $review) => e($review->user?->name ?? '—'),
            ],
            [
                'key' => 'rating',
                'label' => 'admin.reviews.column_rating',
                'align' => 'center',
                'sortable' => true,
                'format' => fn (Review $review) => $this->starsCell($review->rating),
            ],
            [
                'key' => 'comment',
                'label' => 'admin.reviews.column_comment',
                'format' => fn (Review $review) => e(Str::limit($review->comment, 80)),
            ],
            [
                'key' => 'is_verified_purchase',
                'label' => 'admin.reviews.column_verified',
                'align' => 'center',
                'format' => fn (Review $review) => $this->booleanBadge($review->is_verified_purchase),
            ],
            [
                'key' => 'status',
                'label' => 'admin.reviews.column_status',
                'align' => 'center',
                'sortable' => true,
                'format' => fn (Review $review) => $this->badge($review->status->label(), $review->status->color()),
            ],
            [
                'key' => 'admin_reply',
                'label' => 'admin.reviews.column_reply',
                'align' => 'center',
                'format' => fn (Review $review) => $review->admin_reply
                    ? $this->badge(__('admin.reviews.reply_present'), 'success')
                    : $this->badge(__('admin.reviews.reply_absent'), 'neutral'),
            ],
            [
                'key' => 'helpful_count',
                'label' => 'admin.reviews.column_helpful',
                'align' => 'center',
                'sortable' => true,
            ],
            [
                'key' => 'created_at',
                'label' => 'admin.reviews.column_date',
                'sortable' => true,
                'align' => 'center',
                'format' => fn (Review $review) => $review->created_at?->translatedFormat('Y-m-d H:i'),
            ],
        ];
    }

    public function filters(): array
    {
        return [
            ['key' => 'status', 'type' => 'select', 'label' => 'admin.reviews.filter_status', 'column' => 'status',
                'options' => fn () => collect(ReviewStatus::cases())->mapWithKeys(fn (ReviewStatus $s) => [$s->value => $s->label()])->all()],
            ['key' => 'rating', 'type' => 'rating', 'label' => 'admin.reviews.filter_rating',
                'options' => fn () => collect(range(1, 5))->mapWithKeys(fn (int $r) => [$r => str_repeat('★', $r)])->all()],
            ['key' => 'verified', 'type' => 'verified', 'label' => 'admin.reviews.filter_verified',
                'options' => fn () => ['1' => __('admin.common.yes'), '0' => __('admin.common.no')]],
            ['key' => 'has_reply', 'type' => 'has_reply', 'label' => 'admin.reviews.filter_has_reply',
                'options' => fn () => ['1' => __('admin.reviews.reply_present'), '0' => __('admin.reviews.reply_absent')]],
            ['key' => 'product_id', 'type' => 'select', 'label' => 'admin.reviews.filter_product', 'column' => 'product_id',
                'options' => fn () => Product::query()->with('translations')->orderBy('sku')->get()->mapWithKeys(fn (Product $p) => [$p->id => $p->translate('ar')?->name])->all()],
            ['key' => 'created_at', 'type' => 'date_range', 'label' => 'admin.reviews.column_date', 'column' => 'created_at'],
        ];
    }

    /**
     * approve/reject only - no 'delete' (decision 2: no delete for this
     * resource, bulk or otherwise). AdminController::bulkAction() maps
     * both to the 'update' ability (only 'delete' itself needs the delete
     * ability - see its own docblock), which ReviewPolicy actually has.
     *
     * @return list<array<string, mixed>>
     */
    public function bulkActions(): array
    {
        return [
            ['key' => 'approve', 'label' => 'admin.reviews.action_approve', 'permission' => 'reviews.update'],
            ['key' => 'reject', 'label' => 'admin.reviews.action_reject', 'permission' => 'reviews.update'],
        ];
    }

    public function rowActions(): array
    {
        return [
            [
                'key' => 'view',
                'label' => 'admin.table.actions_view',
                'icon' => 'eye',
                'url' => fn (Review $review) => route('admin.reviews.show', $review->id),
                'permission' => 'reviews.view',
            ],
            // route()'s extra array key ('status') that doesn't match a
            // {placeholder} is appended as a query string automatically -
            // a row action's own submitAsPost() (admin/layout.js) builds a
            // bare hidden form (_token/_method only, no body fields), so
            // this is the only way the target status reaches the
            // controller at all; without it every click would 422 on the
            // missing `status` field regardless of which button was
            // pressed.
            [
                'key' => 'approve',
                'label' => 'admin.reviews.action_approve',
                'icon' => 'check',
                'url' => fn (Review $review) => route('admin.reviews.status', ['id' => $review->id, 'status' => ReviewStatus::Approved->value]),
                'method' => 'post',
                'permission' => 'reviews.update',
            ],
            [
                'key' => 'reject',
                'label' => 'admin.reviews.action_reject',
                'icon' => 'x',
                'url' => fn (Review $review) => route('admin.reviews.status', ['id' => $review->id, 'status' => ReviewStatus::Rejected->value]),
                'method' => 'post',
                'permission' => 'reviews.update',
            ],
        ];
    }

    public function query(): Builder
    {
        $query = Review::query();

        $this->applyCommentTitleSearch($query);
        $this->applyRatingFilter($query);
        $this->applyVerifiedFilter($query);
        $this->applyHasReplyFilter($query);

        return $query;
    }

    public function with(): array
    {
        return ['product.translations', 'user'];
    }

    public function defaultSort(): array
    {
        return ['key' => 'created_at', 'direction' => 'desc'];
    }

    /**
     * id tiebreaker - same pattern as every AdminTable subclass since
     * Batch 3.5-A.
     */
    public function filteredQuery(): Builder
    {
        $query = parent::filteredQuery();
        $query->orderBy('reviews.id', $this->currentSort()['direction']);

        return $query;
    }

    /**
     * Neither `comment` nor `title` is marked `searchable` in columns()
     * above - the generic engine's own applySearch() wraps every plain
     * searchable column in ONE grouped where(function(){...}), but that
     * grouping is all-or-nothing per column list; mixing a generic-engine
     * OR group with a second, separately-called top-level orWhere() here
     * would NOT nest inside that group, silently turning `WHERE (comment
     * LIKE ?) OR title LIKE ?` into "match every row where title matches,
     * REGARDLESS of every other filter" (OR outruns AND at the top level).
     * Handling both fields entirely inside one manual, explicitly grouped
     * where() avoids that - same category of trap as the recognized-`type`
     * filter bug from Batch 3.5-C1, just on the search path instead of a
     * filter.
     */
    private function applyCommentTitleSearch(Builder $query): void
    {
        $term = $this->currentSearch();

        if ($term === null || $term === '') {
            return;
        }

        $query->where(function (Builder $q) use ($term) {
            $q->where('comment', 'like', "%{$term}%")
                ->orWhere('title', 'like', "%{$term}%");
        });
    }

    private function applyRatingFilter(Builder $query): void
    {
        $rating = $this->request->input('filter.rating');

        if (! in_array($rating, ['1', '2', '3', '4', '5'], true)) {
            return;
        }

        $query->where('rating', (int) $rating);
    }

    private function applyVerifiedFilter(Builder $query): void
    {
        $verified = $this->request->input('filter.verified');

        if (! in_array($verified, ['0', '1'], true)) {
            return;
        }

        $query->where('is_verified_purchase', $verified === '1');
    }

    private function applyHasReplyFilter(Builder $query): void
    {
        $hasReply = $this->request->input('filter.has_reply');

        if (! in_array($hasReply, ['0', '1'], true)) {
            return;
        }

        $hasReply === '1' ? $query->whereNotNull('admin_reply') : $query->whereNull('admin_reply');
    }

    private function starsCell(int $rating): string
    {
        return str_repeat('★', $rating).str_repeat('☆', 5 - $rating);
    }

    private function productCell(Review $review): string
    {
        $name = $review->product?->translate(app()->getLocale())?->name;
        $url = e(route('admin.products.edit', $review->product_id));

        return '<a href="'.$url.'" class="text-primary hover:underline">'.e($name ?: '—').'</a>';
    }
}
