@extends('layouts.admin')

@section('content')
    <x-admin.page
        :title="__('admin.banners.title')"
        :breadcrumbs="[
            ['label' => __('admin.layout.breadcrumb_home'), 'href' => route('admin.dashboard')],
            ['label' => __('admin.banners.title')],
        ]"
    >
        <x-slot:actions>
            @if (auth('admin')->user()?->can('banners.create'))
                <x-ui.button :href="route('admin.banners.create')" size="sm">
                    {{ __('admin.table.create') }}
                </x-ui.button>
            @endif
        </x-slot:actions>

        <x-admin.table :table="$table" />
    </x-admin.page>
@endsection
