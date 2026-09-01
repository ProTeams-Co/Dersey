@extends('layouts.admin')

@section('content')
    <x-admin.page
        :title="__('admin.pages.title')"
        :breadcrumbs="[
            ['label' => __('admin.layout.breadcrumb_home'), 'href' => route('admin.dashboard')],
            ['label' => __('admin.pages.title')],
        ]"
    >
        <x-slot:actions>
            @if (auth('admin')->user()?->can('pages.create'))
                <x-ui.button :href="route('admin.pages.create')" size="sm">
                    {{ __('admin.table.create') }}
                </x-ui.button>
            @endif
        </x-slot:actions>

        <x-admin.table :table="$table" />
    </x-admin.page>
@endsection
