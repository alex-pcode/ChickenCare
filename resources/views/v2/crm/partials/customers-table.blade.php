@php
    $url = route('app.crm.index', ['tab' => 'customers']);
    $current = route('app.crm.index', ['tab' => 'customers', 'sort' => $sort, 'dir' => $dir]);
@endphp

{{-- data-refresh-src keeps the chosen order when the list is fetched again --}}
<div data-refresh-src="{{ $current }}">
    @if ($customers->isEmpty())
        <x-v2.empty :title="__('crm.customers.empty_title')" :description="__('crm.customers.empty_description')" image="images/v2/hen-shrug-sm.webp" />
    @else
        <x-v2.table class="crmv2-rows">
            <x-slot:head>
                <x-v2.table.th column="name" :sort="$sort" :dir="$dir" :url="$url" hx-target="#crm-customers-table" hx-swap="innerHTML">{{ __('crm.customers.table.name') }}</x-v2.table.th>
                <x-v2.table.th>{{ __('crm.customers.table.phone') }}</x-v2.table.th>
                <x-v2.table.th>{{ __('crm.customers.table.notes') }}</x-v2.table.th>
                <x-v2.table.th column="created_at" :sort="$sort" :dir="$dir" :url="$url" hx-target="#crm-customers-table" hx-swap="innerHTML">{{ __('crm.customers.table.added') }}</x-v2.table.th>
                <x-v2.table.th :num="true">{{ __('crm.customers.table.actions') }}</x-v2.table.th>
            </x-slot:head>
            @foreach ($customers as $customer)
                @include('crm.partials.customer-row', ['customer' => $customer])
            @endforeach
        </x-v2.table>
    @endif
</div>
