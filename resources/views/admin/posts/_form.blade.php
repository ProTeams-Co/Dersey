@php
    $locales = ['ar' => __('admin.form.locale_ar'), 'en' => __('admin.form.locale_en')];
    $missingLocales = collect($locales)->keys()->mapWithKeys(fn ($locale) => [
        $locale => $model->exists && blank(optional($model->translate($locale))->title),
    ])->all();
    $statusOptions = collect(\App\Enums\PostStatus::cases())->mapWithKeys(fn ($case) => [$case->value => $case->label()])->all();
    $authorOptions = \App\Models\Admin::query()->orderBy('name')->pluck('name', 'id')->all();
@endphp

<x-admin.section :title="__('admin.posts.field_category')">
    <x-form.select
        name="post_category_id"
        :label="__('admin.posts.field_category')"
        :options="$categoryOptions"
        :placeholder="__('admin.posts.field_category_none')"
        :value="old('post_category_id', $model->post_category_id)"
        :error="$errors->first('post_category_id')"
    />

    <x-form.select
        name="author_id"
        :label="__('admin.posts.field_author')"
        :options="$authorOptions"
        :value="old('author_id', $model->author_id ?? auth('admin')->id())"
        :error="$errors->first('author_id')"
    />

    <input type="hidden" name="is_featured" value="0">
    <x-form.toggle name="is_featured" :label="__('admin.posts.field_featured')" :checked="old('is_featured', $model->is_featured ?? false)" />
</x-admin.section>

<x-admin.section :title="__('admin.posts.field_featured_image')">
    <x-admin.media-picker
        name="featured_image"
        :existing="$model->featured_image ? [$model->featured_image] : []"
        :label="__('admin.posts.field_featured_image')"
    />
</x-admin.section>

<x-admin.section :title="__('admin.posts.section_publishing')">
    <x-form.select
        name="status"
        data-post-status-select
        :label="__('admin.posts.field_status')"
        :options="$statusOptions"
        :value="old('status', $model->status?->value ?? 'draft')"
        :error="$errors->first('status')"
        required
    />

    <x-form.input
        type="datetime-local"
        name="published_at"
        data-post-published-at
        :label="__('admin.posts.field_published_at')"
        :hint="__('admin.posts.field_published_at_hint')"
        :value="old('published_at', $model->published_at?->format('Y-m-d\TH:i'))"
        :error="$errors->first('published_at')"
    />

    <x-form.input
        type="number" min="0"
        name="reading_time"
        :label="__('admin.posts.field_reading_time')"
        :value="old('reading_time', $model->reading_time ?? 0)"
        :error="$errors->first('reading_time')"
    />
</x-admin.section>

<x-admin.section :title="__('admin.posts.field_tags')">
    <div class="max-h-48 space-y-1 overflow-y-auto rounded-lg border border-border-interactive p-3">
        @foreach ($tagOptions as $tagId => $label)
            <label class="flex items-center gap-2 text-sm text-ink">
                <input type="checkbox" name="tag_ids[]" value="{{ $tagId }}" @checked(in_array($tagId, old('tag_ids', $selectedTagIds ?? []), true))>
                {{ $label }}
            </label>
        @endforeach
    </div>
    <input type="hidden" name="tag_ids[]" value="">
</x-admin.section>

<x-admin.section :title="__('admin.posts.field_title')">
    <x-admin.translatable-tabs id="post-i18n" :locales="$locales" :missing="$missingLocales">
        @foreach ($locales as $locale => $label)
            <div id="post-i18n-panel-{{ $locale }}" data-tab-panel="{{ $locale }}" @if ($locale !== array_key_first($locales)) hidden @endif class="space-y-4">
                <x-form.input
                    :name="'translations['.$locale.'][title]'"
                    :label="__('admin.posts.field_title')"
                    :value="old('translations.'.$locale.'.title', optional($model->translate($locale))->title)"
                    :error="$errors->first('translations.'.$locale.'.title')"
                    required
                />

                <x-form.input
                    :name="'translations['.$locale.'][slug]'"
                    :label="__('admin.posts.field_slug')"
                    dir="ltr"
                    :value="old('translations.'.$locale.'.slug', optional($model->translate($locale))->slug)"
                    :hint="__('admin.form.slug_change_warning')"
                    :error="$errors->first('translations.'.$locale.'.slug')"
                />

                <x-form.textarea
                    :name="'translations['.$locale.'][excerpt]'"
                    :label="__('admin.posts.field_excerpt')"
                    :maxlength="500"
                    :value="old('translations.'.$locale.'.excerpt', optional($model->translate($locale))->excerpt)"
                    :error="$errors->first('translations.'.$locale.'.excerpt')"
                />

                <div>
                    <label class="mb-1.5 block text-sm font-medium text-ink">{{ __('admin.posts.field_content') }}</label>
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
            </div>
        @endforeach
    </x-admin.translatable-tabs>
</x-admin.section>

<x-admin.section :title="__('admin.posts.section_seo')">
    <x-admin.translatable-tabs id="post-seo-i18n" :locales="$locales">
        @foreach ($locales as $locale => $label)
            @php $seo = $model->exists ? $model->seoMetas()->where('locale', $locale)->first() : null; @endphp
            <div id="post-seo-i18n-panel-{{ $locale }}" data-tab-panel="{{ $locale }}" @if ($locale !== array_key_first($locales)) hidden @endif class="space-y-4">
                <x-form.input
                    :name="'seo['.$locale.'][title]'"
                    :label="__('admin.posts.field_seo_title')"
                    maxlength="255"
                    :value="old('seo.'.$locale.'.title', $seo?->title)"
                    :error="$errors->first('seo.'.$locale.'.title')"
                />

                <x-form.textarea
                    :name="'seo['.$locale.'][description]'"
                    :label="__('admin.posts.field_seo_description')"
                    :maxlength="500"
                    :value="old('seo.'.$locale.'.description', $seo?->description)"
                    :error="$errors->first('seo.'.$locale.'.description')"
                />

                <x-admin.media-picker
                    :name="'seo['.$locale.'][og_image]'"
                    :existing="$seo?->og_image ? [$seo->og_image] : []"
                    :label="__('admin.posts.field_seo_og_image')"
                />

                <x-form.input
                    :name="'seo['.$locale.'][canonical_url]'"
                    :label="__('admin.posts.field_seo_canonical')"
                    dir="ltr"
                    :value="old('seo.'.$locale.'.canonical_url', $seo?->canonical_url)"
                    :error="$errors->first('seo.'.$locale.'.canonical_url')"
                />

                <input type="hidden" name="seo[{{ $locale }}][robots]" value="index, follow">
                <label class="flex items-center gap-2 text-sm text-ink">
                    <input
                        type="checkbox"
                        name="seo[{{ $locale }}][robots]"
                        value="noindex, nofollow"
                        @checked(old('seo.'.$locale.'.robots', $seo?->robots) === 'noindex, nofollow')
                    >
                    {{ __('admin.posts.field_seo_noindex') }}
                </label>
            </div>
        @endforeach
    </x-admin.translatable-tabs>
</x-admin.section>
