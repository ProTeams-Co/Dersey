<?php

namespace App\Support\Admin\Tables;

use App\Models\PostCategory;
use App\Support\Admin\AdminTable;
use Illuminate\Database\Eloquent\Builder;

class PostCategoriesTable extends AdminTable
{
    public function columns(): array
    {
        return [
            [
                'key' => 'name',
                'label' => 'admin.post_categories.column_name',
                'sortable' => true,
                'translatable' => true,
                'searchable' => false,
                'format' => fn (PostCategory $category) => $this->nameCell($category),
            ],
            [
                'key' => 'posts_count',
                'label' => 'admin.post_categories.column_posts_count',
                'align' => 'center',
                'format' => fn (PostCategory $category) => (string) $category->posts_count,
            ],
            [
                'key' => 'sort',
                'label' => 'admin.post_categories.column_sort',
                'align' => 'center',
                'sortable' => true,
            ],
        ];
    }

    public function filters(): array
    {
        return [];
    }

    public function rowActions(): array
    {
        return [
            [
                'key' => 'edit',
                'label' => 'admin.table.actions_edit',
                'icon' => 'pencil',
                'url' => fn (PostCategory $category) => route('admin.post-categories.edit', $category->id),
                'permission' => 'posts.update',
            ],
            [
                'key' => 'delete',
                'label' => 'admin.table.actions_delete',
                'icon' => 'trash',
                'url' => fn (PostCategory $category) => route('admin.post-categories.destroy', $category->id),
                'method' => 'delete',
                'permission' => 'posts.delete',
                'confirm' => true,
            ],
        ];
    }

    public function query(): Builder
    {
        return PostCategory::query()->withCount('posts');
    }

    public function translatedSearchColumns(): array
    {
        return ['name'];
    }

    public function with(): array
    {
        return ['translations'];
    }

    public function defaultSort(): array
    {
        return ['key' => 'sort', 'direction' => 'asc'];
    }

    public function filteredQuery(): Builder
    {
        $query = parent::filteredQuery();
        $query->orderBy('post_categories.id', $this->currentSort()['direction']);

        return $query;
    }

    private function nameCell(PostCategory $category): string
    {
        $name = $category->translate(app()->getLocale())?->name;
        $url = e(route('admin.post-categories.edit', $category->id));

        return '<a href="'.$url.'" class="text-primary hover:underline">'.e($name ?: '—').'</a>';
    }
}
