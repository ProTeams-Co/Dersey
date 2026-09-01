@extends('layouts.admin')

@php
    $canDelete = $model->canBeDeleted();
    $blockers = $model->deletionBlockers();
@endphp

@section('content')
    <x-admin.page
        :title="__('admin.pages.edit_title')"
        :breadcrumbs="[
            ['label' => __('admin.layout.breadcrumb_home'), 'href' => route('admin.dashboard')],
            ['label' => __('admin.pages.title'), 'href' => route('admin.pages.index')],
            ['label' => __('admin.pages.edit_title')],
        ]"
    >
        @if ($model->isProtected())
            <x-ui.alert type="info" class="mb-6">
                {{ __('admin.pages.protected_notice') }}
            </x-ui.alert>
        @endif

        <x-admin.form :action="route('admin.pages.update', $model->id)" method="PUT" translatable class="max-w-2xl space-y-6">
            @include('admin.pages._form')

            <div class="flex items-center gap-2">
                <x-ui.button type="submit">{{ __('admin.table.save') }}</x-ui.button>
                <x-ui.button variant="outline" :href="route('admin.pages.index')">{{ __('admin.table.back_to_list') }}</x-ui.button>
            </div>
        </x-admin.form>

        <div class="mt-6 border-t border-line pt-6">
            @if ($canDelete)
                <a
                    href="{{ route('admin.pages.destroy', $model->id) }}"
                    data-row-action-method="delete"
                    data-confirm
                    data-confirm-message="{{ __('admin.table.confirm_bulk_action') }}"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-danger/30 px-3 py-1.5 text-sm font-medium text-danger transition-colors duration-150 ease-smooth hover:bg-danger/10 motion-reduce:transition-none"
                >
                    <x-ui.icon name="trash" class="h-4 w-4" />
                    {{ __('admin.table.actions_delete') }}
                </a>
            @else
                <span
                    class="inline-flex cursor-not-allowed items-center gap-1.5 rounded-lg border border-line px-3 py-1.5 text-sm font-medium text-muted opacity-60"
                    title="{{ __('admin.table.delete_disabled_tooltip', ['reason' => implode(', ', array_map('__', $blockers))]) }}"
                >
                    <x-ui.icon name="trash" class="h-4 w-4" />
                    {{ __('admin.table.actions_delete') }}
                </span>
            @endif
        </div>
    </x-admin.page>
@endsection
