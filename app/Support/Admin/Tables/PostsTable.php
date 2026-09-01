<?php

namespace App\Support\Admin\Tables;

use App\Enums\PostStatus;
use App\Models\Admin;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Tag;
use App\Support\Admin\AdminTable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;

/**
 * Batch 3.5-C1 - same trashed-only row-actions swap as PagesTable (see its
 * own docblock for why). category/author/tags all eager-loaded via with()
 * to keep the list at a fixed query count regardless of row count.
 */
class PostsTable extends AdminTable
{
    public function columns(): array
    {
        return [
            [
                'key' => 'featured_image',
                'label' => 'admin.posts.column_image',
                'format' => fn (Post $post) => $this->thumbnailCell($post),
            ],
            [
                'key' => 'title',
                'label' => 'admin.posts.column_title',
                'sortable' => true,
                'translatable' => true,
                'searchable' => false,
                'format' => fn (Post $post) => $this->titleCell($post),
            ],
            [
                'key' => 'category',
                'label' => 'admin.posts.column_category',
                'format' => fn (Post $post) => e($post->category?->translate('ar')?->name ?? '—'),
            ],
            [
                'key' => 'author',
                'label' => 'admin.posts.column_author',
                'format' => fn (Post $post) => e($post->author?->name ?? '—'),
            ],
            [
                'key' => 'status',
                'label' => 'admin.posts.column_status',
                'align' => 'center',
                'sortable' => true,
                'format' => fn (Post $post) => $this->badge($post->status->label(), $post->status->color()),
            ],
            [
                'key' => 'published_at',
                'label' => 'admin.posts.column_published_at',
                'sortable' => true,
                'align' => 'center',
                'format' => fn (Post $post) => $post->published_at?->translatedFormat('Y-m-d H:i') ?? '—',
            ],
            [
                'key' => 'views_count',
                'label' => 'admin.posts.column_views',
                'align' => 'center',
                'sortable' => true,
            ],
            [
                'key' => 'is_featured',
                'label' => 'admin.posts.column_featured',
                'align' => 'center',
                'format' => fn (Post $post) => $this->booleanBadge($post->is_featured),
            ],
        ];
    }

    public function filters(): array
    {
        return [
            ['key' => 'post_category_id', 'type' => 'select', 'label' => 'admin.posts.filter_category', 'column' => 'post_category_id',
                'options' => fn () => PostCategory::query()->with('translations')->orderBy('sort')->get()->mapWithKeys(fn (PostCategory $c) => [$c->id => $c->translate('ar')?->name])->all()],
            ['key' => 'status', 'type' => 'select', 'label' => 'admin.posts.filter_status', 'column' => 'status',
                'options' => fn () => collect(PostStatus::cases())->mapWithKeys(fn (PostStatus $s) => [$s->value => $s->label()])->all()],
            ['key' => 'author_id', 'type' => 'select', 'label' => 'admin.posts.filter_author', 'column' => 'author_id',
                'options' => fn () => Admin::query()->orderBy('name')->pluck('name', 'id')->all()],
            ['key' => 'is_featured', 'type' => 'boolean', 'label' => 'admin.posts.filter_featured', 'column' => 'is_featured'],
            ['key' => 'published_at', 'type' => 'date_range', 'label' => 'admin.posts.column_published_at', 'column' => 'published_at'],
            // Custom type ('tag', not 'select') deliberately - the generic
            // applyFilters() engine's own 'select' handling would run
            // $query->where('tag', $value) (no such column on `posts`)
            // ALONGSIDE applyTagFilter()'s correct whereHas() below, since
            // both would fire for the same submitted filter key. Same
            // "type it doesn't recognize, handle it manually" pattern as
            // CouponsTable's own 'coupon_status'/BannersTable's
            // 'banner_status'.
            ['key' => 'tag', 'type' => 'tag', 'label' => 'admin.posts.filter_tag',
                'options' => fn () => Tag::query()->with('translations')->get()->mapWithKeys(fn (Tag $t) => [$t->id => $t->translate('ar')?->name])->all()],
            ['key' => 'trashed', 'type' => 'trashed_only', 'label' => 'admin.posts.filter_trashed', 'options' => fn () => ['1' => __('admin.posts.filter_trashed')]],
        ];
    }

    public function rowActions(): array
    {
        if ($this->request->input('filter.trashed') === '1') {
            return [
                [
                    'key' => 'restore',
                    'label' => 'admin.table.actions_restore',
                    'icon' => 'rotate-ccw',
                    'url' => fn (Post $post) => route('admin.posts.restore', $post->id),
                    'method' => 'post',
                    'permission' => 'posts.update',
                ],
            ];
        }

        return [
            [
                'key' => 'edit',
                'label' => 'admin.table.actions_edit',
                'icon' => 'pencil',
                'url' => fn (Post $post) => route('admin.posts.edit', $post->id),
                'permission' => 'posts.update',
            ],
            [
                'key' => 'delete',
                'label' => 'admin.table.actions_delete',
                'icon' => 'trash',
                'url' => fn (Post $post) => route('admin.posts.destroy', $post->id),
                'method' => 'delete',
                'permission' => 'posts.delete',
                'confirm' => true,
            ],
        ];
    }

    public function query(): Builder
    {
        $query = Post::query();

        $this->applyTrashedFilter($query);
        $this->applyTagFilter($query);

        return $query;
    }

    public function translatedSearchColumns(): array
    {
        return ['title'];
    }

    /**
     * category/author are plain belongsTo (no N+1 risk beyond the usual
     * eager-load), tags is a morphToMany - all three needed unconditionally
     * by columns() above, per Task's own "من غير N+1" requirement.
     */
    public function with(): array
    {
        return ['translations', 'category.translations', 'author', 'tags'];
    }

    public function defaultSort(): array
    {
        return ['key' => 'published_at', 'direction' => 'desc'];
    }

    public function filteredQuery(): Builder
    {
        $query = parent::filteredQuery();
        $query->orderBy('posts.id', $this->currentSort()['direction']);

        return $query;
    }

    private function applyTrashedFilter(Builder $query): void
    {
        if ($this->request->input('filter.trashed') === '1') {
            $query->onlyTrashed();
        }
    }

    /**
     * Not handled by the generic applyFilters() engine (no `relation` type
     * fits a morphToMany membership check cleanly against a single tag id
     * the way it's written for a plain belongsTo/hasMany) - applied here
     * exactly like CouponsTable's own status filter.
     */
    private function applyTagFilter(Builder $query): void
    {
        $tagId = $this->request->input('filter.tag');

        if ($tagId === null || $tagId === '') {
            return;
        }

        $query->whereHas('tags', fn (Builder $q) => $q->where('tags.id', $tagId));
    }

    private function thumbnailCell(Post $post): string
    {
        if (! $post->featured_image) {
            return '<span class="flex h-10 w-16 items-center justify-center rounded bg-surface text-muted" style="width:4rem;height:2.5rem" width="64" height="40"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-5 w-5" aria-hidden="true"><rect width="18" height="18" x="3" y="3" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/></svg></span>';
        }

        $url = e(Storage::disk(config('filesystems.default'))->url($post->featured_image));

        return '<img src="'.$url.'" alt="" loading="lazy" class="h-10 w-16 rounded-md object-cover">';
    }

    private function titleCell(Post $post): string
    {
        $title = $post->translate(app()->getLocale())?->title;
        $url = e(route('admin.posts.edit', $post->id));

        return '<a href="'.$url.'" class="text-primary hover:underline">'.e($title ?: '—').'</a>';
    }
}
