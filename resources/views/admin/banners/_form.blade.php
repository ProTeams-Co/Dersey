@php
    $locales = ['ar' => __('admin.form.locale_ar'), 'en' => __('admin.form.locale_en')];
    $missingLocales = collect($locales)->keys()->mapWithKeys(fn ($locale) => [
        $locale => $model->exists && blank(optional($model->translate($locale))->alt),
    ])->all();
    $positionOptions = collect(\App\Enums\BannerPosition::cases())->mapWithKeys(fn ($case) => [$case->value => $case->label()])->all();
@endphp

<x-admin.section :title="__('admin.banners.field_position')">
    <x-form.select
        name="position"
        :label="__('admin.banners.field_position')"
        :options="$positionOptions"
        :value="old('position', $model->position?->value)"
        :error="$errors->first('position')"
        required
    />

    <x-form.input
        type="number" min="0"
        name="sort"
        :label="__('admin.banners.field_sort')"
        :value="old('sort', $model->sort ?? 0)"
    />

    <input type="hidden" name="is_active" value="0">
    <x-form.toggle name="is_active" :label="__('admin.banners.field_is_active')" :checked="old('is_active', $model->is_active ?? true)" />
</x-admin.section>

<x-admin.section :title="__('admin.banners.field_image')">
    <x-admin.media-picker
        name="image"
        :existing="$model->image ? [$model->image] : []"
        :label="__('admin.banners.field_image')"
        :hint="__('admin.banners.field_image_hint')"
    />

    <x-admin.media-picker
        name="image_mobile"
        :existing="$model->image_mobile ? [$model->image_mobile] : []"
        :label="__('admin.banners.field_image_mobile')"
        :hint="__('admin.banners.field_image_mobile_hint')"
    />
</x-admin.section>

<x-admin.section :title="__('admin.banners.field_link')">
    <x-form.input
        type="text"
        name="link"
        dir="ltr"
        :label="__('admin.banners.field_link')"
        :value="old('link', $model->link)"
        :hint="__('admin.banners.field_link_hint')"
        :error="$errors->first('link')"
    />
</x-admin.section>

<x-admin.section :title="__('admin.banners.section_validity')">
    <x-form.input
        type="datetime-local"
        name="starts_at"
        :label="__('admin.banners.field_starts_at')"
        :value="old('starts_at', $model->starts_at?->format('Y-m-d\TH:i'))"
        :error="$errors->first('starts_at')"
    />

    <x-form.input
        type="datetime-local"
        name="ends_at"
        :label="__('admin.banners.field_ends_at')"
        :value="old('ends_at', $model->ends_at?->format('Y-m-d\TH:i'))"
        :error="$errors->first('ends_at')"
    />
</x-admin.section>

<x-admin.section :title="__('admin.banners.field_title')">
    <x-admin.translatable-tabs id="banner-i18n" :locales="$locales" :missing="$missingLocales">
        @foreach ($locales as $locale => $label)
            <div id="banner-i18n-panel-{{ $locale }}" data-tab-panel="{{ $locale }}" @if ($locale !== array_key_first($locales)) hidden @endif class="space-y-4">
                <x-form.input
                    :name="'translations['.$locale.'][title]'"
                    :label="__('admin.banners.field_title')"
                    :value="old('translations.'.$locale.'.title', optional($model->translate($locale))->title)"
                    :error="$errors->first('translations.'.$locale.'.title')"
                />

                <x-form.input
                    :name="'translations['.$locale.'][subtitle]'"
                    :label="__('admin.banners.field_subtitle')"
                    :value="old('translations.'.$locale.'.subtitle', optional($model->translate($locale))->subtitle)"
                    :error="$errors->first('translations.'.$locale.'.subtitle')"
                />

                <x-form.input
                    :name="'translations['.$locale.'][button_text]'"
                    :label="__('admin.banners.field_button_text')"
                    :value="old('translations.'.$locale.'.button_text', optional($model->translate($locale))->button_text)"
                    :error="$errors->first('translations.'.$locale.'.button_text')"
                />

                <x-form.input
                    :name="'translations['.$locale.'][alt]'"
                    :label="__('admin.banners.field_alt')"
                    :hint="__('admin.banners.field_alt_hint')"
                    :value="old('translations.'.$locale.'.alt', optional($model->translate($locale))->alt)"
                    :error="$errors->first('translations.'.$locale.'.alt')"
                    required
                />
            </div>
        @endforeach
    </x-admin.translatable-tabs>
</x-admin.section>
