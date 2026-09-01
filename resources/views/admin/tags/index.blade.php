@extends('layouts.admin')

@section('content')
    <x-admin.page
        :title="__('admin.tags.title')"
        :breadcrumbs="[
            ['label' => __('admin.layout.breadcrumb_home'), 'href' => route('admin.dashboard')],
            ['label' => __('admin.tags.title')],
        ]"
    >
        <x-slot:actions>
            @if (auth('admin')->user()?->can('posts.create'))
                <x-ui.button :href="route('admin.tags.create')" size="sm">
                    {{ __('admin.table.create') }}
                </x-ui.button>
            @endif
        </x-slot:actions>

        <x-admin.table :table="$table" />
    </x-admin.page>
@endsection
