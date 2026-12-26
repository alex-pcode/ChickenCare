{{-- data-refresh-src keeps the search and filter when the list is fetched again --}}
<div data-refresh-src="{{ route('app.customers.index', request()->only('status', 'search')) }}">
    @if ($customers->isEmpty())
        @php($filtered = request()->filled('search') || request()->filled('status'))
        <x-v2.empty :title="__('ui_v2.crm.customers_empty_title')"
            :description="__($filtered ? 'ui_v2.crm.customers_none_description' : 'ui_v2.crm.customers_empty_description')"
            image="images/v2/hen-shrug-sm.webp" />
        {{-- The add form's target has to exist before the first customer --}}
        <table hidden><tbody id="customers-body"></tbody></table>
    @else
        <x-v2.table class="crmv2-rows" body-id="customers-body">
            <x-slot:head>
                <x-v2.table.th>{{ __('ui_v2.crm.name') }}</x-v2.table.th>
                <x-v2.table.th>{{ __('ui_v2.crm.phone') }}</x-v2.table.th>
                <x-v2.table.th>{{ __('ui_v2.crm.notes') }}</x-v2.table.th>
                <x-v2.table.th>{{ __('ui_v2.crm.status') }}</x-v2.table.th>
                <x-v2.table.th :num="true">{{ __('ui_v2.crm.actions') }}</x-v2.table.th>
            </x-slot:head>
            @foreach ($customers as $customer)
                @include('customers.partials.entry-row', ['customer' => $customer])
            @endforeach
        </x-v2.table>
    @endif
</div>
