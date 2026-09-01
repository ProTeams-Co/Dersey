@php
    $locales = ['ar' => __('admin.form.locale_ar'), 'en' => __('admin.form.locale_en')];
    $missingLocales = collect($locales)->keys()->mapWithKeys(fn ($locale) => [
        $locale => $model->exists && blank(optional($model->translate($locale))->title),
    ])->all();
    $isProtected = $model->isProtected();
@endphp

<x-admin.section :title="__('admin.pages.field_template')">
    <x-form.input
        name="template"
        :label="__('admin.pages.field_template')"
        dir="ltr"
        :value="old('template', $model->template ?? 'default')"
        :hint="$isProtected ? __('admin.pages.template_locked_hint') : null"
        :error="$errors->first('template')"
        :disabled="$isProtected"
        required
    />

    @if ($isProtected)
        {{-- The template field above is disabled, so nothing submits under
             its name at all - this hidden input is what actually carries
             the unchanged value through. Without it, $data['template']
             would be absent, PagesController::rules()'s `required` rule
             would 422 on a totally unrelated reason (missing field), not
             PageObserver's own protection check. --}}
        <input type="hidden" name="template" value="{{ $model->template }}">
    @endif

    <x-form.input
        type="number" min="0"
        name="sort"
        :label="__('admin.pages.field_sort')"
        :value="old('sort', $model->sort ?? 0)"
    />

    @if ($isProtected)
        {{-- Same reasoning as `template` above: a protected page's
             is_active must always submit as 1, never rely on a disabled
             checkbox's own (non-submitting) state or its hidden "0"
             fallback, which would otherwise trip PageObserver::saving()'s
             deactivate guard on every single save of this page. --}}
        <input type="hidden" name="is_active" value="1">
        <p class="text-sm text-ink">
            <span class="font-medium">{{ __('admin.pages.field_is_active') }}:</span>
            {{ __('admin.common.yes') }}
            <span class="text-xs text-muted">({{ __('admin.pages.is_active_locked_hint') }})</span>
        </p>
    @else
        <input type="hidden" name="is_active" value="0">
        <x-form.toggle name="is_active" :label="__('admin.pages.field_is_active')" :checked="old('is_active', $model->is_active ?? true)" />
    @endif

    <input type="hidden" name="show_in_footer" value="0">
    <x-form.toggle name="show_in_footer" :label="__('admin.pages.field_show_in_footer')" :checked="old('show_in_footer', $model->show_in_footer ?? true)" />
</x-admin.section>

<x-admin.section :title="__('admin.pages.field_title')">
    <x-admin.translatable-tabs id="page-i18n" :locales="$locales" :missing="$missingLocales">
        @foreach ($locales as $locale => $label)
            <div id="page-i18n-panel-{{ $locale }}" data-tab-panel="{{ $locale }}" @if ($locale !== array_key_first($locales)) hidden @endif class="space-y-4">
                <x-form.input
                    :name="'translations['.$locale.'][title]'"
                    :label="__('admin.pages.field_title')"
                    :value="old('translations.'.$locale.'.title', optional($model->translate($locale))->title)"
                    :error="$errors->first('translations.'.$locale.'.title')"
                    data-content-title="{{ $locale }}"
                    required
                />

                <x-form.input
                    :name="'translations['.$locale.'][slug]'"
                    :label="__('admin.pages.field_slug')"
                    dir="ltr"
                    :value="old('translations.'.$locale.'.slug', optional($model->translate($locale))->slug)"
                    :hint="__('admin.form.slug_change_warning')"
                    :error="$errors->first('translations.'.$locale.'.slug')"
                />

                <div>
                    <label class="mb-1.5 block text-sm font-medium text-ink">{{ __('admin.pages.field_content') }}</label>
                    <textarea
                        name="translations[{{ $locale }}][content]"
                        data-editor-lazy
                        data-editor-content-lang="{{ $locale }}"
                        data-editor-upload-url="{{ route('admin.media.store') }}"
                        rows="10"
                    >{{ old('translations.'.$locale.'.content', optional($model->translate($locale))->content) }}</textarea>
                    @error('translations.'.$locale.'.content')
                        <p class="mt-1.5 text-xs text-danger">{{ $message }}</p>
                    @enderror
                </div>

                <x-form.input
                    :name="'translations['.$locale.'][meta_title]'"
                    :label="__('admin.pages.field_meta_title')"
                    maxlength="255"
                    :value="old('translations.'.$locale.'.meta_title', optional($model->translate($locale))->meta_title)"
                    :error="$errors->first('translations.'.$locale.'.meta_title')"
                />

                <x-form.textarea
                    :name="'translations['.$locale.'][meta_description]'"
                    :label="__('admin.pages.field_meta_description')"
                    :maxlength="500"
                    :value="old('translations.'.$locale.'.meta_description', optional($model->translate($locale))->meta_description)"
                    :error="$errors->first('translations.'.$locale.'.meta_description')"
                />
            </div>
        @endforeach
    </x-admin.translatable-tabs>
</x-admin.section>
