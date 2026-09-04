@extends('layouts.admin')

@section('content')
    <x-admin.page
        :title="__('admin.settings.title')"
        :breadcrumbs="[
            ['label' => __('admin.layout.breadcrumb_home'), 'href' => route('admin.dashboard')],
            ['label' => __('admin.settings.title')],
        ]"
    >
        <x-ui.alert type="info" class="mb-6">
            {{ __('admin.settings.env_notice') }}
        </x-ui.alert>

        @php
            $tabLabels = collect($groups)->mapWithKeys(fn ($group, $key) => [$key => __($group['label'])])->all();
        @endphp

        <x-ui.tabs id="settings-tabs" :tabs="$tabLabels">
            @foreach ($groups as $groupKey => $group)
                <div
                    id="settings-tabs-panel-{{ $groupKey }}"
                    role="tabpanel"
                    data-tab-panel="{{ $groupKey }}"
                    aria-labelledby="settings-tabs-tab-{{ $groupKey }}"
                    tabindex="0"
                    @if ($groupKey !== $groups->keys()->first()) hidden @endif
                    class="max-w-2xl"
                >
                    <x-admin.form :action="route('admin.settings.update')" method="PUT" class="space-y-4">
                        <input type="hidden" name="group" value="{{ $groupKey }}">

                        @foreach ($group['fields'] as $fieldKey => $field)
                            @php
                                $fieldName = "fields[{$fieldKey}]";
                                $errorKey = "fields.{$fieldKey}";
                                $labelKey = "admin.settings.field_{$groupKey}_{$fieldKey}";
                            @endphp

                            @if ($field['type'] === 'boolean')
                                <input type="hidden" name="{{ $fieldName }}" value="0">
                                <x-form.toggle
                                    :name="$fieldName"
                                    :label="__($labelKey)"
                                    :checked="old($errorKey, $field['value'])"
                                />
                            @elseif ($fieldKey === 'address_ar' || $fieldKey === 'address_en')
                                <x-form.textarea
                                    :name="$fieldName"
                                    :label="__($labelKey)"
                                    :value="old($errorKey, $field['value'])"
                                    :error="$errors->first($errorKey)"
                                />
                            @elseif ($field['type'] === 'url')
                                <x-form.input
                                    type="url"
                                    dir="ltr"
                                    :name="$fieldName"
                                    :label="__($labelKey)"
                                    :value="old($errorKey, $field['value'])"
                                    :error="$errors->first($errorKey)"
                                />
                            @else
                                <x-form.input
                                    :type="$field['type'] === 'email' ? 'email' : 'text'"
                                    :name="$fieldName"
                                    :label="__($labelKey)"
                                    :value="old($errorKey, $field['value'])"
                                    :error="$errors->first($errorKey)"
                                />
                            @endif
                        @endforeach

                        @if (auth('admin')->user()?->can('settings.update'))
                            <x-ui.button type="submit">{{ __('admin.table.save') }}</x-ui.button>
                        @endif
                    </x-admin.form>
                </div>
            @endforeach
        </x-ui.tabs>
    </x-admin.page>
@endsection

{{--
    Batch 3.6-A - jQuery only (CLAUDE.md §13), type="module" since it uses
    $/window.Dersey and the bundle loads deferred. No import of any kind
    (jQuery is already global via window.$/window.jQuery from admin.js) -
    this is why the hash-sync lives here instead of a separate
    resources/js/admin/*.js module: a new module file would need
    registering in admin.js (a gated shared file), and this needs nothing
    admin.js doesn't already expose globally.

    Piggybacks on x-ui.tabs' own [data-tab-trigger] contract rather than
    reimplementing tab-switching - a real click on the matching trigger
    reuses that component's existing activateTab() logic (panel
    hidden-toggling, aria-selected, etc.) instead of duplicating it here.
--}}
<script type="module">
    $(function () {
        var $tabsRoot = $('[data-tabs="settings-tabs"]');
        if (!$tabsRoot.length) return;

        var hashKey = window.location.hash.replace('#', '');
        if (hashKey) {
            var $trigger = $tabsRoot.find('[data-tab-trigger="' + hashKey + '"]');
            if ($trigger.length) $trigger.trigger('click');
        }

        $tabsRoot.on('click', '[data-tab-trigger]', function () {
            var key = $(this).data('tabTrigger');
            history.replaceState(null, '', '#' + key);
        });
    });
</script>
