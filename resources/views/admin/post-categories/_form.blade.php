@php
    $locales = ['ar' => __('admin.form.locale_ar'), 'en' => __('admin.form.locale_en')];
    $missingLocales = collect($locales)->keys()->mapWithKeys(fn ($locale) => [
        $locale => $model->exists && blank(optional($model->translate($locale))->name),
    ])->all();
@endphp

<x-admin.section :title="__('admin.post_categories.field_name')">
    <x-admin.translatable-tabs id="post-category-i18n" :locales="$locales" :missing="$missingLocales">
        @foreach ($locales as $locale => $label)
            <div id="post-category-i18n-panel-{{ $locale }}" data-tab-panel="{{ $locale }}" @if ($locale !== array_key_first($locales)) hidden @endif class="space-y-4">
                <x-form.input
                    :name="'translations['.$locale.'][name]'"
                    :label="__('admin.post_categories.field_name')"
                    :value="old('translations.'.$locale.'.name', optional($model->translate($locale))->name)"
                    :error="$errors->first('translations.'.$locale.'.name')"
                    required
                />

                <x-form.input
                    :name="'translations['.$locale.'][slug]'"
                    :label="__('admin.post_categories.field_slug')"
                    dir="ltr"
                    :value="old('translations.'.$locale.'.slug', optional($model->translate($locale))->slug)"
                    :hint="$model->exists ? __('admin.form.slug_change_warning') : null"
                    :error="$errors->first('translations.'.$locale.'.slug')"
                />
            </div>
        @endforeach
    </x-admin.translatable-tabs>
</x-admin.section>

<x-admin.section>
    <x-form.input
        type="number" min="0"
        name="sort"
        :label="__('admin.post_categories.field_sort')"
        :value="old('sort', $model->sort ?? 0)"
    />
</x-admin.section>
