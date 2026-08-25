@extends('layouts.admin')

@section('content')
    <x-admin.page
        :title="__('admin.coupons.title')"
        :breadcrumbs="[
            ['label' => __('admin.layout.breadcrumb_home'), 'href' => route('admin.dashboard')],
            ['label' => __('admin.coupons.title')],
        ]"
    >
        <x-slot:actions>
            {{-- auth('admin')->user()->can(), not @can() - see BrandsController's own index.blade.php for why. --}}
            @if (auth('admin')->user()?->can('discounts.create'))
                <x-ui.button :href="route('admin.coupons.create')" size="sm">
                    {{ __('admin.table.create') }}
                </x-ui.button>
            @endif
        </x-slot:actions>

        <x-admin.table :table="$table" />
    </x-admin.page>
@endsection
