<?php

namespace App\Support\Admin\Tables;

use App\Enums\DiscountType;
use App\Models\Coupon;
use App\Support\Admin\AdminTable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Batch 3.5-A - "computed status" (active/disabled/not_started/expired/
 * exhausted) is neither a column nor a PHP accessor used for filtering -
 * it's a SQL CASE expression (statusCaseExpression()), evaluated by the
 * database itself, so `filter.status=expired` can be a real WHERE clause
 * instead of loading every row into PHP to check. The list's own status
 * BADGE (columns()) mirrors the exact same priority in PHP
 * (computedStatus()) purely for display - same logic, two representations
 * (SQL WHERE vs. a formatted string), not two different sources of truth.
 *
 * Delete is NOT a row action here (unlike Task 1's own table) - AdminTable::
 * visibleRowActions() only ever filters by `permission`, with no per-row
 * conditional-disable mechanism for a business rule like
 * Coupon::canBeDeleted() (checked: no other table does this either).
 * Adding one would mean touching AdminTable itself (a shared structure,
 * out of scope without asking first) - the delete button lives on the
 * edit page instead, where a plain Blade @if can disable it directly.
 */
class CouponsTable extends AdminTable
{
    public function columns(): array
    {
        return [
            [
                'key' => 'code',
                'label' => 'admin.coupons.column_code',
                'sortable' => true,
                'format' => fn (Coupon $coupon) => $this->codeCell($coupon),
            ],
            [
                'key' => 'type',
                'label' => 'admin.coupons.column_type',
                'align' => 'center',
                'format' => fn (Coupon $coupon) => $this->badge($coupon->type->label(), $coupon->type->color()),
            ],
            [
                'key' => 'value',
                'label' => 'admin.coupons.column_value',
                'align' => 'center',
                'format' => fn (Coupon $coupon) => $this->valueCell($coupon),
            ],
            [
                'key' => 'min_order_amount',
                'label' => 'admin.coupons.column_min_order',
                'align' => 'end',
                'format' => fn (Coupon $coupon) => $coupon->min_order_amount ? money($coupon->min_order_amount) : '—',
            ],
            [
                'key' => 'max_discount_amount',
                'label' => 'admin.coupons.column_max_discount',
                'align' => 'end',
                'format' => fn (Coupon $coupon) => $coupon->max_discount_amount ? money($coupon->max_discount_amount) : '—',
            ],
            [
                'key' => 'usage',
                'label' => 'admin.coupons.column_usage',
                'align' => 'center',
                'sortable' => true,
                'format' => fn (Coupon $coupon) => $coupon->used_count.' / '.($coupon->usage_limit ?? '∞'),
            ],
            [
                'key' => 'validity',
                'label' => 'admin.coupons.column_validity',
                'format' => fn (Coupon $coupon) => $this->validityCell($coupon),
            ],
            [
                'key' => 'expires_at',
                'label' => 'admin.coupons.column_expires_at',
                'sortable' => true,
                'align' => 'center',
                'format' => fn (Coupon $coupon) => $coupon->expires_at?->translatedFormat('Y-m-d H:i') ?? '—',
            ],
            [
                'key' => 'status',
                'label' => 'admin.coupons.column_status',
                'align' => 'center',
                'format' => fn (Coupon $coupon) => $this->statusBadge($coupon),
            ],
        ];
    }

    public function filters(): array
    {
        return [
            [
                'key' => 'type', 'type' => 'select', 'label' => 'admin.coupons.filter_type', 'column' => 'type',
                'options' => fn () => collect(DiscountType::cases())->mapWithKeys(fn (DiscountType $t) => [$t->value => $t->label()])->all(),
            ],
            [
                'key' => 'status', 'type' => 'coupon_status', 'label' => 'admin.coupons.filter_status',
                'options' => fn () => $this->statusOptions(),
            ],
            ['key' => 'expires_at', 'type' => 'date_range', 'label' => 'admin.coupons.column_expires_at', 'column' => 'expires_at'],
        ];
    }

    public function rowActions(): array
    {
        return [
            [
                'key' => 'edit',
                'label' => 'admin.table.actions_edit',
                'icon' => 'pencil',
                'url' => fn (Coupon $coupon) => route('admin.coupons.edit', $coupon->id),
                'permission' => 'discounts.update',
            ],
        ];
    }

    public function query(): Builder
    {
        $query = Coupon::query();

        $this->applyCodeSearch($query);
        $this->applyStatusFilter($query);

        return $query;
    }

    public function translatedSearchColumns(): array
    {
        return [];
    }

    public function defaultSort(): array
    {
        return ['key' => 'created_at', 'direction' => 'desc'];
    }

    public function perPage(): int
    {
        return 50;
    }

    /**
     * id tiebreaker - same pattern as OrdersTable/InventoryTable/ProductsTable.
     */
    public function filteredQuery(): Builder
    {
        $query = parent::filteredQuery();
        $query->orderBy('coupons.id', $this->currentSort()['direction']);

        return $query;
    }

    private function applyCodeSearch(Builder $query): void
    {
        $term = $this->currentSearch();

        if ($term === null || $term === '') {
            return;
        }

        $query->where('code', 'like', "%{$term}%");
    }

    /**
     * The SQL CASE expression itself - see the class docblock. Bound `now()`
     * twice (once per comparison), not a shared placeholder, since each
     * `?` in the raw string needs its own binding in order.
     */
    private function statusCaseExpression(): string
    {
        return "CASE
            WHEN is_active = 0 THEN 'disabled'
            WHEN starts_at IS NOT NULL AND starts_at > ? THEN 'not_started'
            WHEN expires_at IS NOT NULL AND expires_at < ? THEN 'expired'
            WHEN usage_limit IS NOT NULL AND used_count >= usage_limit THEN 'exhausted'
            ELSE 'active'
        END";
    }

    private function applyStatusFilter(Builder $query): void
    {
        $status = $this->request->input('filter.status');

        if (! in_array($status, ['active', 'disabled', 'not_started', 'expired', 'exhausted'], true)) {
            return;
        }

        $now = now();

        $query->whereRaw($this->statusCaseExpression().' = ?', [$now, $now, $status]);
    }

    /**
     * Same priority as statusCaseExpression() above, in PHP - for the list's
     * own status badge. Not read from the SQL expression's result (that's
     * only ever evaluated inside a WHERE, never SELECTed) - a fresh,
     * independent evaluation of the identical rule, on an already-loaded
     * model, no extra query either way.
     */
    private function computedStatus(Coupon $coupon): string
    {
        if (! $coupon->is_active) {
            return 'disabled';
        }

        if ($coupon->hasNotStartedYet()) {
            return 'not_started';
        }

        if ($coupon->isExpired()) {
            return 'expired';
        }

        if ($coupon->hasReachedUsageLimit()) {
            return 'exhausted';
        }

        return 'active';
    }

    private function statusBadge(Coupon $coupon): string
    {
        return match ($this->computedStatus($coupon)) {
            'active' => $this->badge(__('admin.coupons.status_active'), 'success'),
            'disabled' => $this->badge(__('admin.coupons.status_disabled'), 'neutral'),
            'not_started' => $this->badge(__('admin.coupons.status_not_started'), 'accent'),
            'expired' => $this->badge(__('admin.coupons.status_expired'), 'danger'),
            'exhausted' => $this->badge(__('admin.coupons.status_exhausted'), 'warning'),
        };
    }

    /**
     * @return array<string, string>
     */
    private function statusOptions(): array
    {
        return [
            'active' => __('admin.coupons.status_active'),
            'disabled' => __('admin.coupons.status_disabled'),
            'not_started' => __('admin.coupons.status_not_started'),
            'expired' => __('admin.coupons.status_expired'),
            'exhausted' => __('admin.coupons.status_exhausted'),
        ];
    }

    private function codeCell(Coupon $coupon): string
    {
        $url = e(route('admin.coupons.edit', $coupon->id));

        return '<a href="'.$url.'" class="text-primary hover:underline" dir="ltr">'.e($coupon->code).'</a>';
    }

    /**
     * Fixed -> money(), Percent -> "20%" (never money() - it's a raw
     * percentage, not an amount), FreeShipping -> dash (value is unused/0).
     */
    private function valueCell(Coupon $coupon): string
    {
        return match ($coupon->type) {
            DiscountType::Fixed => money($coupon->value),
            DiscountType::Percent => $coupon->value.'%',
            DiscountType::FreeShipping => '—',
        };
    }

    private function validityCell(Coupon $coupon): string
    {
        $from = $coupon->starts_at?->translatedFormat('Y-m-d') ?? '—';
        $to = $coupon->expires_at?->translatedFormat('Y-m-d') ?? '—';

        return e($from.' – '.$to);
    }
}
