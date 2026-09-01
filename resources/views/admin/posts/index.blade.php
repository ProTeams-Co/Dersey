@extends('layouts.admin')

@section('content')
    <x-admin.page
        :title="__('admin.posts.title')"
        :breadcrumbs="[
            ['label' => __('admin.layout.breadcrumb_home'), 'href' => route('admin.dashboard')],
            ['label' => __('admin.posts.title')],
        ]"
    >
        <x-slot:actions>
            @if (auth('admin')->user()?->can('posts.create'))
                <x-ui.button :href="route('admin.posts.create')" size="sm">
                    {{ __('admin.table.create') }}
                </x-ui.button>
            @endif
        </x-slot:actions>

        <x-admin.table :table="$table" />
    </x-admin.page>
@endsection
