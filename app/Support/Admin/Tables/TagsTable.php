<?php

namespace App\Support\Admin\Tables;

use App\Models\Tag;
use App\Support\Admin\AdminTable;
use Illuminate\Database\Eloquent\Builder;

class TagsTable extends AdminTable
{
    public function columns(): array
    {
        return [
            [
                'key' => 'name',
                'label' => 'admin.tags.column_name',
                'sortable' => true,
                'translatable' => true,
                'searchable' => false,
                'format' => fn (Tag $tag) => $this->nameCell($tag),
            ],
            [
                'key' => 'posts_count',
                'label' => 'admin.tags.column_posts_count',
                'align' => 'center',
                'format' => fn (Tag $tag) => (string) $tag->posts_count,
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
                'url' => fn (Tag $tag) => route('admin.tags.edit', $tag->id),
                'permission' => 'posts.update',
            ],
            [
                'key' => 'delete',
                'label' => 'admin.table.actions_delete',
                'icon' => 'trash',
                'url' => fn (Tag $tag) => route('admin.tags.destroy', $tag->id),
                'method' => 'delete',
                'permission' => 'posts.delete',
                'confirm' => true,
            ],
        ];
    }

    public function query(): Builder
    {
        return Tag::query()->withCount('posts');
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
        return ['key' => 'id', 'direction' => 'desc'];
    }

    public function filteredQuery(): Builder
    {
        $query = parent::filteredQuery();
        $query->orderBy('tags.id', $this->currentSort()['direction']);

        return $query;
    }

    private function nameCell(Tag $tag): string
    {
        $name = $tag->translate(app()->getLocale())?->name;
        $url = e(route('admin.tags.edit', $tag->id));

        return '<a href="'.$url.'" class="text-primary hover:underline">'.e($name ?: '—').'</a>';
    }
}
