<?php

namespace App\Support\Admin\Tables;

use App\Enums\BannerPosition;
use App\Models\Banner;
use App\Support\Admin\AdminTable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Batch 3.5-B - "computed status" (active/disabled/not_started/expired)
 * follows CouponsTable's exact pattern (Batch 3.5-A): a SQL CASE expression
 * for the WHERE-clause filter, mirrored in PHP for the list's own badge -
 * same priority in both, two representations of one rule, not two sources
 * of truth. No 'exhausted' state here (that was Coupon::usage_limit, which
 * Banner has no equivalent of).
 *
 * Delete IS a row action here (unlike CouponsTable) - decision 3.5-B/3.3
 * makes deletion unconditional (no Banner::canBeDeleted() exists, no
 * business rule ever disables it), so there is no reason to move it off
 * the list the way Coupon's conditional delete had to be.
 */
class BannersTable extends AdminTable
{
    public function columns(): array
    {
        return [
            [
                'key' => 'image',
                'label' => 'admin.banners.column_image',
                'format' => fn (Banner $banner) => $this->thumbnailCell($banner),
            ],
            [
                'key' => 'position',
                'label' => 'admin.banners.column_position',
                'align' => 'center',
                'sortable' => true,
                'format' => fn (Banner $banner) => $this->badge($banner->position->label(), $banner->position->color()),
            ],
            [
                'key' => 'title',
                'label' => 'admin.banners.column_title',
                'sortable' => true,
                'translatable' => true,
                'searchable' => false,
                'format' => fn (Banner $banner) => $this->titleCell($banner),
            ],
            [
                'key' => 'link',
                'label' => 'admin.banners.column_link',
                'format' => fn (Banner $banner) => $this->linkCell($banner),
            ],
            [
                'key' => 'validity',
                'label' => 'admin.banners.column_validity',
                'format' => fn (Banner $banner) => $this->validityCell($banner),
            ],
            [
                'key' => 'clicks_count',
                'label' => 'admin.banners.column_clicks',
                'align' => 'center',
                'sortable' => true,
            ],
            [
                'key' => 'sort',
                'label' => 'admin.banners.column_sort',
                'align' => 'center',
                'sortable' => true,
            ],
            [
                'key' => 'status',
                'label' => 'admin.banners.column_status',
                'align' => 'center',
                'format' => fn (Banner $banner) => $this->statusBadge($banner),
            ],
        ];
    }

    public function filters(): array
    {
        return [
            [
                'key' => 'position', 'type' => 'select', 'label' => 'admin.banners.filter_position', 'column' => 'position',
                'options' => fn () => collect(BannerPosition::cases())->mapWithKeys(fn (BannerPosition $p) => [$p->value => $p->label()])->all(),
            ],
            [
                'key' => 'status', 'type' => 'banner_status', 'label' => 'admin.banners.filter_status',
                'options' => fn () => $this->statusOptions(),
            ],
        ];
    }

    public function rowActions(): array
    {
        return [
            [
                'key' => 'edit',
                'label' => 'admin.table.actions_edit',
                'icon' => 'pencil',
                'url' => fn (Banner $banner) => route('admin.banners.edit', $banner->id),
                'permission' => 'banners.update',
            ],
            [
                'key' => 'toggle',
                'label' => 'admin.table.actions_toggle',
                'icon' => 'power',
                'url' => fn (Banner $banner) => route('admin.banners.toggle', $banner->id),
                'method' => 'post',
                'permission' => 'banners.update',
            ],
            [
                'key' => 'delete',
                'label' => 'admin.table.actions_delete',
                'icon' => 'trash',
                'url' => fn (Banner $banner) => route('admin.banners.destroy', $banner->id),
                'method' => 'delete',
                'permission' => 'banners.delete',
                'confirm' => true,
            ],
        ];
    }

    public function query(): Builder
    {
        $query = Banner::query();

        $this->applyStatusFilter($query);

        return $query;
    }

    public function translatedSearchColumns(): array
    {
        return ['title'];
    }

    /**
     * titleCell() calls $banner->translate() (HasTranslations), which reads
     * the already-loaded `translations` relation - without this, every row
     * would either lazy-load individually (a real N+1) or, since
     * Model::preventLazyLoading() is on outside production, throw a
     * LazyLoadingViolationException the first time the column renders.
     */
    public function with(): array
    {
        return ['translations'];
    }

    public function defaultSort(): array
    {
        return ['key' => 'sort', 'direction' => 'asc'];
    }

    /**
     * id tiebreaker - same pattern as CouponsTable/OrdersTable/
     * InventoryTable/ProductsTable (Batch 3.5-A's own docblock: prevents a
     * duplicated/dropped row across two consecutive pages when the sorted
     * column has tied values).
     */
    public function filteredQuery(): Builder
    {
        $query = parent::filteredQuery();
        $query->orderBy('banners.id', $this->currentSort()['direction']);

        return $query;
    }

    /**
     * Same priority as statusCaseExpression() below, evaluated in SQL only
     * inside a WHERE - see applyStatusFilter().
     */
    private function statusCaseExpression(): string
    {
        return "CASE
            WHEN is_active = 0 THEN 'disabled'
            WHEN starts_at IS NOT NULL AND starts_at > ? THEN 'not_started'
            WHEN ends_at IS NOT NULL AND ends_at < ? THEN 'expired'
            ELSE 'active'
        END";
    }

    private function applyStatusFilter(Builder $query): void
    {
        $status = $this->request->input('filter.status');

        if (! in_array($status, ['active', 'disabled', 'not_started', 'expired'], true)) {
            return;
        }

        $now = now();

        $query->whereRaw($this->statusCaseExpression().' = ?', [$now, $now, $status]);
    }

    /**
     * Independent PHP evaluation of the exact same rule, for the list's own
     * badge - not read back from the SQL expression (only ever evaluated
     * inside a WHERE, never SELECTed).
     */
    private function computedStatus(Banner $banner): string
    {
        if (! $banner->is_active) {
            return 'disabled';
        }

        if ($banner->starts_at !== null && $banner->starts_at->isFuture()) {
            return 'not_started';
        }

        if ($banner->ends_at !== null && $banner->ends_at->isPast()) {
            return 'expired';
        }

        return 'active';
    }

    private function statusBadge(Banner $banner): string
    {
        return match ($this->computedStatus($banner)) {
            'active' => $this->badge(__('admin.banners.status_active'), 'success'),
            'disabled' => $this->badge(__('admin.banners.status_disabled'), 'neutral'),
            'not_started' => $this->badge(__('admin.banners.status_not_started'), 'accent'),
            'expired' => $this->badge(__('admin.banners.status_expired'), 'danger'),
        };
    }

    /**
     * @return array<string, string>
     */
    private function statusOptions(): array
    {
        return [
            'active' => __('admin.banners.status_active'),
            'disabled' => __('admin.banners.status_disabled'),
            'not_started' => __('admin.banners.status_not_started'),
            'expired' => __('admin.banners.status_expired'),
        ];
    }

    /**
     * A plain HTML `onerror` attribute, not a jQuery handler - this is a
     * passive rendering fallback (no interaction, no Ajax, no state), not
     * the kind of behavior CLAUDE.md §13 reserves for jQuery/core/ajax.js.
     * Wiring it through admin/table.js instead would mean touching a shared
     * file for a one-row-cell concern.
     */
    private function thumbnailCell(Banner $banner): string
    {
        $url = e(Storage::disk(config('filesystems.default'))->url($banner->image));

        return '<img src="'.$url.'" alt="" loading="lazy" class="h-10 w-16 rounded-md object-cover" '
            .'onerror="this.onerror=null;this.src=\'\';this.classList.add(\'bg-neutral-200\');">';
    }

    private function titleCell(Banner $banner): string
    {
        $title = $banner->translate(app()->getLocale())?->title;
        $url = e(route('admin.banners.edit', $banner->id));

        return '<a href="'.$url.'" class="text-primary hover:underline">'.e($title ?: '—').'</a>';
    }

    private function linkCell(Banner $banner): string
    {
        if (! $banner->link) {
            return '—';
        }

        $short = Str::limit($banner->link, 40);

        return '<span dir="ltr" class="text-xs text-muted">'.e($short).'</span>';
    }

    private function validityCell(Banner $banner): string
    {
        $from = $banner->starts_at?->translatedFormat('Y-m-d') ?? '—';
        $to = $banner->ends_at?->translatedFormat('Y-m-d') ?? '—';

        return e($from.' – '.$to);
    }
}
