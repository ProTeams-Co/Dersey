<?php

namespace App\Support\Admin\Tables;

use App\Models\Page;
use App\Support\Admin\AdminTable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Batch 3.5-C1 - "trashed only" filter follows ProductsTable's own
 * precedent exactly (onlyTrashed(), not a boolean column comparison).
 *
 * rowActions() returns a DIFFERENT static list depending on whether the
 * trashed filter is currently active, rather than a per-row conditional -
 * AdminTable::visibleRowActions() has no mechanism for the latter (the
 * same documented CLAUDE.md §19 gap CouponsTable's own docblock explains),
 * but since "trashed only" means every row on the page really is trashed,
 * swapping the whole action set for that one request is enough and needs
 * no change to AdminTable itself.
 */
class PagesTable extends AdminTable
{
    public function columns(): array
    {
        return [
            [
                'key' => 'title',
                'label' => 'admin.pages.column_title',
                'sortable' => true,
                'translatable' => true,
                'searchable' => false,
                'format' => fn (Page $page) => $this->titleCell($page),
            ],
            [
                'key' => 'template',
                'label' => 'admin.pages.column_template',
                'sortable' => true,
            ],
            [
                'key' => 'is_active',
                'label' => 'admin.pages.column_is_active',
                'align' => 'center',
                'format' => fn (Page $page) => $this->booleanBadge($page->is_active),
            ],
            [
                'key' => 'show_in_footer',
                'label' => 'admin.pages.column_show_in_footer',
                'align' => 'center',
                'format' => fn (Page $page) => $this->booleanBadge($page->show_in_footer),
            ],
            [
                'key' => 'sort',
                'label' => 'admin.pages.column_sort',
                'align' => 'center',
                'sortable' => true,
            ],
            [
                'key' => 'protected',
                'label' => 'admin.pages.column_protected',
                'align' => 'center',
                'format' => fn (Page $page) => $page->isProtected()
                    ? $this->badge(__('admin.pages.badge_protected'), 'accent')
                    : '—',
            ],
        ];
    }

    public function filters(): array
    {
        return [
            ['key' => 'template', 'type' => 'select', 'label' => 'admin.pages.filter_template', 'column' => 'template',
                'options' => fn () => Page::query()->distinct()->orderBy('template')->pluck('template', 'template')->all()],
            ['key' => 'is_active', 'type' => 'boolean', 'label' => 'admin.pages.filter_is_active', 'column' => 'is_active'],
            ['key' => 'trashed', 'type' => 'trashed_only', 'label' => 'admin.pages.filter_trashed', 'options' => fn () => ['1' => __('admin.pages.filter_trashed')]],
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
                    'url' => fn (Page $page) => route('admin.pages.restore', $page->id),
                    'method' => 'post',
                    'permission' => 'pages.update',
                ],
            ];
        }

        // No 'delete' row action - AdminTable::visibleRowActions() has no
        // per-row conditional-disable mechanism (documented CLAUDE.md §19
        // gap, same one CouponsTable's own docblock explains), and a
        // protected page's delete button must be disabled with a tooltip,
        // not just error out after the click. Same fix Coupon's own
        // conditional delete used: the button lives on the edit page,
        // where a plain Blade @if has full control - see pages/edit.blade.php.
        return [
            [
                'key' => 'edit',
                'label' => 'admin.table.actions_edit',
                'icon' => 'pencil',
                'url' => fn (Page $page) => route('admin.pages.edit', $page->id),
                'permission' => 'pages.update',
            ],
        ];
    }

    public function query(): Builder
    {
        $query = Page::query();

        $this->applyTrashedFilter($query);

        return $query;
    }

    public function translatedSearchColumns(): array
    {
        return ['title'];
    }

    public function with(): array
    {
        return ['translations'];
    }

    public function defaultSort(): array
    {
        return ['key' => 'sort', 'direction' => 'asc'];
    }

    /**
     * id tiebreaker - same pattern as every other AdminTable subclass since
     * Batch 3.5-A (CouponsTable/OrdersTable/InventoryTable/ProductsTable).
     */
    public function filteredQuery(): Builder
    {
        $query = parent::filteredQuery();
        $query->orderBy('pages.id', $this->currentSort()['direction']);

        return $query;
    }

    private function applyTrashedFilter(Builder $query): void
    {
        if ($this->request->input('filter.trashed') === '1') {
            $query->onlyTrashed();
        }
    }

    private function titleCell(Page $page): string
    {
        $title = $page->translate(app()->getLocale())?->title;
        $url = e(route('admin.pages.edit', $page->id));

        return '<a href="'.$url.'" class="text-primary hover:underline">'.e($title ?: '—').'</a>';
    }
}
