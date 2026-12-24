@php
    $typeOptions = collect(\App\Enums\DiscountType::cases())->mapWithKeys(fn ($case) => [$case->value => $case->label()])->all();
    $currentType = old('type', $model->type?->value);
    $fixedDisplayValue = old('value', $model->type === \App\Enums\DiscountType::Fixed ? number_format($model->value / 100, 2, '.', '') : null);
    $percentDisplayValue = old('value', $model->type === \App\Enums\DiscountType::Percent ? $model->value : null);
@endphp

<div data-coupon-form>
    <x-admin.section :title="__('admin.coupons.field_code')">
        <x-form.input
            name="code"
            :label="__('admin.coupons.field_code')"
            dir="ltr"
            :value="old('code', $model->code)"
            :hint="__('admin.coupons.field_code_hint')"
            :error="$errors->first('code')"
            required
        />

        <x-form.select
            name="type"
            data-coupon-type-select
            :label="__('admin.coupons.field_type')"
            :options="$typeOptions"
            :value="$currentType"
            :error="$errors->first('type')"
            required
        />

        <div data-coupon-field="value-fixed" @if ($currentType !== \App\Enums\DiscountType::Fixed->value) hidden @endif>
            <x-form.input
                type="text"
                name="value"
                dir="ltr"
                :disabled="$currentType !== \App\Enums\DiscountType::Fixed->value"
                :label="__('admin.coupons.field_value_fixed')"
                :value="$fixedDisplayValue"
                :error="$errors->first('value')"
            />
        </div>

        <div data-coupon-field="value-percent" @if ($currentType !== \App\Enums\DiscountType::Percent->value) hidden @endif>
            <x-form.input
                type="number" min="1" max="100" step="1"
                name="value"
                :disabled="$currentType !== \App\Enums\DiscountType::Percent->value"
                :label="__('admin.coupons.field_value_percent')"
                :value="$percentDisplayValue"
                :error="$errors->first('value')"
            />
        </div>
    </x-admin.section>

    <x-admin.section :title="__('admin.coupons.section_conditions')">
        <x-form.input
            type="text"
            name="min_order_amount"
            dir="ltr"
            :label="__('admin.coupons.field_min_order_amount')"
            :value="old('min_order_amount', $model->min_order_amount ? number_format($model->min_order_amount->minor() / 100, 2, '.', '') : null)"
            :error="$errors->first('min_order_amount')"
        />

        <x-form.input
            type="text"
            name="max_discount_amount"
            dir="ltr"
            :label="__('admin.coupons.field_max_discount_amount')"
            :value="old('max_discount_amount', $model->max_discount_amount ? number_format($model->max_discount_amount->minor() / 100, 2, '.', '') : null)"
            :error="$errors->first('max_discount_amount')"
        />

        {{--
            first_order_only deliberately absent (Batch 4.1, CLAUDE.md §19) -
            CouponService::validate() already skips this check silently
            whenever there's no logged-in user, and with no customer auth
            yet every checkout is a guest. A toggle with no real effect is a
            control that lies about doing something - see store.
            maintenance_mode's identical precedent (Batch 3.6-A).
        --}}
    </x-admin.section>

    <x-admin.section :title="__('admin.coupons.section_usage_limits')">
        <x-form.input
            type="number" min="1"
            name="usage_limit"
            :label="__('admin.coupons.field_usage_limit')"
            :value="old('usage_limit', $model->usage_limit)"
            :error="$errors->first('usage_limit')"
        />

        <x-form.input
            type="number" min="1"
            name="usage_limit_per_user"
            :label="__('admin.coupons.field_usage_limit_per_user')"
            :value="old('usage_limit_per_user', $model->usage_limit_per_user)"
            :error="$errors->first('usage_limit_per_user')"
        />
    </x-admin.section>

    <x-admin.section :title="__('admin.coupons.section_validity')">
        <x-form.input
            type="datetime-local"
            name="starts_at"
            :label="__('admin.coupons.field_starts_at')"
            :value="old('starts_at', $model->starts_at?->format('Y-m-d\TH:i'))"
            :error="$errors->first('starts_at')"
        />

        <x-form.input
            type="datetime-local"
            name="expires_at"
            :label="__('admin.coupons.field_expires_at')"
            :value="old('expires_at', $model->expires_at?->format('Y-m-d\TH:i'))"
            :error="$errors->first('expires_at')"
        />

        <input type="hidden" name="is_active" value="0">
        <x-form.toggle name="is_active" :label="__('admin.coupons.field_is_active')" :checked="old('is_active', $model->is_active ?? true)" />
    </x-admin.section>

    <x-admin.section :title="__('admin.coupons.section_restrictions')">
        <p class="mb-3 text-xs text-muted">{{ __('admin.coupons.restrictions_hint') }}</p>

        <div>
            <p class="mb-1.5 block text-sm font-medium text-ink">{{ __('admin.coupons.field_categories') }}</p>
            <div class="max-h-48 space-y-1 overflow-y-auto rounded-lg border border-border-interactive p-3">
                @foreach ($categoryOptions as $categoryId => $label)
                    <label class="flex items-center gap-2 text-sm text-ink">
                        <input type="checkbox" name="category_ids[]" value="{{ $categoryId }}" @checked(in_array($categoryId, old('category_ids', $selectedCategoryIds ?? []), true))>
                        {{ $label }}
                    </label>
                @endforeach
            </div>
            <input type="hidden" name="category_ids[]" value="">
        </div>

        <div class="mt-4">
            <p class="mb-1.5 block text-sm font-medium text-ink">{{ __('admin.coupons.field_products') }}</p>
            <div class="max-h-48 space-y-1 overflow-y-auto rounded-lg border border-border-interactive p-3">
                @foreach ($productOptions as $productId => $label)
                    <label class="flex items-center gap-2 text-sm text-ink">
                        <input type="checkbox" name="product_ids[]" value="{{ $productId }}" @checked(in_array($productId, old('product_ids', $selectedProductIds ?? []), true))>
                        {{ $label }}
                    </label>
                @endforeach
            </div>
            <input type="hidden" name="product_ids[]" value="">
        </div>
    </x-admin.section>
</div>

{{--
    Batch 3.5-A - jQuery, not vanilla JS (CLAUDE.md §13: jQuery is the
    sole owner of every interaction in this project). type="module" since
    this inline script uses jQuery - the bundle loads with defer, so a
    plain script tag can't rely on it being ready yet.
--}}
<script type="module">
    $(document).on('change', '[data-coupon-type-select]', function () {
        const type = $(this).val();
        const $fixed = $('[data-coupon-field="value-fixed"]');
        const $percent = $('[data-coupon-field="value-percent"]');

        $fixed.prop('hidden', type !== 'fixed');
        $fixed.find('input[name="value"]').prop('disabled', type !== 'fixed');

        $percent.prop('hidden', type !== 'percent');
        $percent.find('input[name="value"]').prop('disabled', type !== 'percent');
    });
</script>
