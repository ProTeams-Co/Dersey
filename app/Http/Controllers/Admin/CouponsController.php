<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DiscountType;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Product;
use App\Support\Admin\AdminTable;
use App\Support\Admin\Tables\CouponsTable;
use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Batch 3.5-A - index/create/store/edit/update/destroy/bulkAction all come
 * from AdminController untouched (same "how much does this resource
 * actually need beyond the base classes" question BrandsController's own
 * docblock asks - just rules()/beforeSave()/afterSave(), plus one small
 * custom toggle() action for the list's activate/deactivate row action).
 * destroy() is also untouched - CouponObserver::deleting() (not this
 * controller) is what actually enforces Coupon::canBeDeleted(), the same
 * split CategoryObserver/AttributeValueObserver already established.
 */
class CouponsController extends AdminController
{
    /**
     * @var list<int>|null
     */
    private ?array $pendingCategoryIds = null;

    /**
     * @var list<int>|null
     */
    private ?array $pendingProductIds = null;

    protected function newModel(): Model
    {
        return new Coupon;
    }

    protected function newTable(Request $request): AdminTable
    {
        return new CouponsTable($request);
    }

    public function create(): View
    {
        $this->authorize('create', Coupon::class);

        return view('admin.coupons.create', [
            'model' => $this->newModel(),
            'categoryOptions' => $this->categoryOptions(),
            'productOptions' => $this->productOptions(),
        ]);
    }

    public function edit(int|string $id): View
    {
        $model = $this->findOrFail($id);
        $this->authorize('update', $model);

        return view('admin.coupons.edit', [
            'model' => $model,
            'categoryOptions' => $this->categoryOptions(),
            'productOptions' => $this->productOptions(),
            'selectedCategoryIds' => $model->categories()->pluck('categories.id')->all(),
            'selectedProductIds' => $model->products()->pluck('products.id')->all(),
            // Task 3's own "read-only, paginated" usage log - eager-loads
            // user/order once for the whole page (user is nullable, a
            // guest checkout has none) so the table never N+1s regardless
            // of how many usage rows exist.
            'usages' => $model->usages()->with(['user', 'order'])->latest()->orderBy('id', 'desc')->paginate(20, pageName: 'usages_page'),
        ]);
    }

    /**
     * code normalization (trim + uppercase) has to happen BEFORE
     * $request->validate() runs inside the parent store()/update() (not in
     * beforeSave(), which only runs AFTER validation) - the uniqueness
     * check itself (rules() below) must see the normalized value, or
     * "  save50  " and "SAVE50" would both pass validation as "different"
     * codes and collide at the DB's unique constraint instead, a 500 not
     * the intended 422. Same reasoning for the category_ids/product_ids
     * "nothing checked" placeholder - stripped here so a real integer/
     * exists `.*` rule in rules() never sees a null entry (see
     * ProductsController::sanitizeArrayInputs()'s own identical fix).
     */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $this->normalizeRequest($request);

        return parent::store($request);
    }

    public function update(Request $request, int|string $id): JsonResponse|RedirectResponse
    {
        $this->normalizeRequest($request);

        return parent::update($request, $id);
    }

    /**
     * Batch 3.5-A - flips is_active from the list's own row action, same
     * shape as ProductVariantsController::toggle() (Batch 3.2-B).
     */
    public function toggle(int|string $id): RedirectResponse
    {
        $coupon = $this->findOrFail($id);
        $this->authorize('update', $coupon);

        $coupon->update(['is_active' => ! $coupon->is_active]);

        return redirect()->route('admin.coupons.index')->with('status', __('admin.crud.updated'));
    }

    private function normalizeRequest(Request $request): void
    {
        if ($request->filled('code')) {
            $request->merge(['code' => strtoupper(trim($request->string('code')->toString()))]);
        }

        foreach (['category_ids', 'product_ids'] as $key) {
            if ($request->has($key)) {
                $request->merge([
                    $key => collect($request->input($key, []))
                        ->filter(fn ($id) => $id !== null && $id !== '')
                        ->values()
                        ->all(),
                ]);
            }
        }
    }

    /**
     * `first_order_only` deliberately has no rule here (Batch 4.1, same
     * reasoning as `maintenance_mode`'s exclusion from config/admin-
     * settings.php in Batch 3.6-A) - CouponService::validate() already
     * skips this check silently whenever $user is null, and with no
     * customer auth yet every checkout is a guest, so the setting has no
     * real effect right now. A toggle with no effect is a control that
     * lies about doing something. validate() only returns keys with a
     * rule defined, so any `first_order_only` in the request body is
     * dropped before it ever reaches beforeSave()/the model - the column
     * and any existing row values are untouched, only the admin form's
     * ability to change it going forward is gone. See CLAUDE.md §19.
     *
     * @return array<string, mixed>
     */
    protected function rules(?Model $model = null): array
    {
        $type = request()->input('type');

        return [
            'code' => [
                'required', 'string', 'max:255',
                $model?->exists
                    ? Rule::unique('coupons', 'code')->ignore($model->id)
                    : 'unique:coupons,code',
            ],
            'type' => ['required', Rule::enum(DiscountType::class)],
            // Percent's value is a raw 0-100 percentage (never a money
            // amount - CLAUDE.md/the model's own docblock), Fixed's is a
            // major-unit decimal string converted in beforeSave() below,
            // FreeShipping's is unused (the field is hidden client-side,
            // forced to 0 in beforeSave() regardless of what arrives here).
            'value' => match ($type) {
                DiscountType::Percent->value => ['required', 'integer', 'min:1', 'max:100'],
                DiscountType::Fixed->value => ['required', 'regex:/^\d+(\.\d{1,2})?$/'],
                default => ['nullable'],
            },
            'min_order_amount' => ['nullable', 'regex:/^\d+(\.\d{1,2})?$/'],
            'max_discount_amount' => ['nullable', 'regex:/^\d+(\.\d{1,2})?$/'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'usage_limit_per_user' => ['nullable', 'integer', 'min:1'],
            'is_active' => ['boolean'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after:starts_at'],
            'category_ids' => ['sometimes', 'array'],
            'category_ids.*' => ['integer', 'exists:categories,id'],
            'product_ids' => ['sometimes', 'array'],
            'product_ids.*' => ['integer', 'exists:products,id'],
        ];
    }

    /**
     * Batch 3.2-M's own convention (Money::fromMajor() before the cast
     * ever sees a decimal string) applied to two different columns:
     * min_order_amount/max_discount_amount go through MoneyCast normally,
     * but `value` does NOT have MoneyCast at all (a plain integer column
     * whose meaning depends on `type` - see the model's own docblock), so
     * its conversion has to happen here by hand, not via the cast.
     */
    protected function beforeSave(Model $model, array &$data): void
    {
        $type = DiscountType::from($data['type']);

        $data['value'] = match ($type) {
            DiscountType::Fixed => Money::fromMajor($data['value'])->minor(),
            DiscountType::Percent => (int) $data['value'],
            DiscountType::FreeShipping => 0,
        };

        $data['min_order_amount'] = Money::fromMajorNullable($data['min_order_amount'] ?? null);
        $data['max_discount_amount'] = Money::fromMajorNullable($data['max_discount_amount'] ?? null);

        $this->pendingCategoryIds = Arr::pull($data, 'category_ids', null);
        $this->pendingProductIds = Arr::pull($data, 'product_ids', null);
    }

    /**
     * sync() (Eloquent's own attach/detach diff against the couponables
     * pivot, not a manual delete-then-reinsert) - null means the field was
     * never submitted at all (e.g. this batch's own JSON-only PATCH
     * paths), not "clear everything", so it's left untouched; an empty
     * array (everything unchecked) is a real, intentional sync([]).
     */
    protected function afterSave(Model $model, array $data): void
    {
        if ($this->pendingCategoryIds !== null) {
            $model->categories()->sync($this->pendingCategoryIds);
        }

        if ($this->pendingProductIds !== null) {
            $model->products()->sync($this->pendingProductIds);
        }
    }

    /**
     * @return array<int, string>
     */
    private function categoryOptions(): array
    {
        return Category::withDepth()->defaultOrder()->with('translations')->get()
            ->mapWithKeys(fn (Category $category) => [
                $category->id => str_repeat('— ', $category->depth).$category->translate('ar')?->name,
            ])
            ->all();
    }

    /**
     * @return array<int, string>
     */
    private function productOptions(): array
    {
        return Product::query()->with('translations')->orderBy('sku')->get()
            ->mapWithKeys(fn (Product $product) => [$product->id => $product->translate('ar')?->name.' ('.$product->sku.')'])
            ->all();
    }
}
