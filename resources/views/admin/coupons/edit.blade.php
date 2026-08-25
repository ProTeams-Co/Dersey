@extends('layouts.admin')

@section('content')
    @php
        $canDelete = $model->canBeDeleted();
    @endphp

    <x-admin.page
        :title="__('admin.coupons.edit_title')"
        :breadcrumbs="[
            ['label' => __('admin.layout.breadcrumb_home'), 'href' => route('admin.dashboard')],
            ['label' => __('admin.coupons.title'), 'href' => route('admin.coupons.index')],
            ['label' => __('admin.coupons.edit_title')],
        ]"
    >
        <x-admin.form :action="route('admin.coupons.update', $model->id)" method="PUT" class="max-w-2xl space-y-6">
            @include('admin.coupons._form')

            <div class="flex items-center gap-2">
                <x-ui.button type="submit">{{ __('admin.table.save') }}</x-ui.button>
                <x-ui.button variant="outline" :href="route('admin.coupons.index')">{{ __('admin.table.back_to_list') }}</x-ui.button>

                @if ($canDelete)
                    <a
                        href="{{ route('admin.coupons.destroy', $model->id) }}"
                        data-row-action-method="delete"
                        data-confirm
                        data-confirm-message="{{ __('admin.table.confirm_bulk_action') }}"
                        class="ms-auto inline-flex items-center gap-1.5 rounded-lg border border-danger/30 px-3 py-1.5 text-sm font-medium text-danger transition-colors duration-150 ease-smooth hover:bg-danger/10 motion-reduce:transition-none"
                    >
                        <x-ui.icon name="trash" class="h-4 w-4" />
                        {{ __('admin.coupons.delete_button') }}
                    </a>
                @else
                    <span
                        class="ms-auto inline-flex cursor-not-allowed items-center gap-1.5 rounded-lg border border-line px-3 py-1.5 text-sm font-medium text-muted opacity-50"
                        title="{{ __('admin.coupons.delete_blocked_hint') }}"
                    >
                        <x-ui.icon name="trash" class="h-4 w-4" />
                        {{ __('admin.coupons.delete_button') }}
                    </span>
                @endif
            </div>
        </x-admin.form>

        <x-admin.section :title="__('admin.coupons.section_usages')" class="mt-6 max-w-4xl">
            @if ($usages->isEmpty())
                <p class="text-sm text-muted">{{ __('admin.coupons.usage_none') }}</p>
            @else
                <div class="overflow-x-auto rounded-xl border border-line">
                    <table class="w-full text-start text-sm">
                        <thead class="border-b border-line bg-surface">
                            <tr>
                                <th class="px-3 py-2 text-start font-medium text-muted">{{ __('admin.coupons.usage_column_date') }}</th>
                                <th class="px-3 py-2 text-start font-medium text-muted">{{ __('admin.coupons.usage_column_user') }}</th>
                                <th class="px-3 py-2 text-start font-medium text-muted">{{ __('admin.coupons.usage_column_order') }}</th>
                                <th class="px-3 py-2 text-start font-medium text-muted">{{ __('admin.coupons.usage_column_discount') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($usages as $usage)
                                <tr>
                                    <td class="px-3 py-2 text-ink">{{ $usage->created_at->translatedFormat('Y-m-d H:i') }}</td>
                                    <td class="px-3 py-2 text-ink">{{ $usage->user?->name ?? __('admin.coupons.usage_guest') }}</td>
                                    <td class="px-3 py-2">
                                        <a href="{{ route('admin.orders.show', $usage->order_id) }}" class="text-primary hover:underline" dir="ltr">
                                            {{ $usage->order->order_number }}
                                        </a>
                                    </td>
                                    <td class="px-3 py-2 text-ink">{{ money($usage->discount_amount) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-3">
                    {{ $usages->onEachSide(1)->links() }}
                </div>
            @endif
        </x-admin.section>
    </x-admin.page>
@endsection
