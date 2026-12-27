@if ($sales->isEmpty())
    @if ($sales->total() > 0)
        {{-- The last row on this page was deleted: show the last page there is --}}
        <div hx-get="{{ $sales->url($sales->lastPage()) }}" hx-trigger="load" hx-target="#sales-table-container" hx-swap="innerHTML" hx-replace-url="true"></div>
    @elseif ($period ?? null)
        <x-v2.empty :title="__('ui_v2.crm.sales_none_in_period')" image="images/v2/hen-shrug-sm.webp" />
    @else
        <x-v2.empty :title="__('ui_v2.crm.sales_empty_title')" :description="__('ui_v2.crm.sales_empty_description')" image="images/v2/hen-shrug-sm.webp" />
    @endif
    {{-- The add form's target has to exist before the first sale --}}
    <table hidden><tbody id="sales-body"></tbody></table>
@else
    <x-v2.table class="crmv2-rows" body-id="sales-body">
        <x-slot:head>
            <x-v2.table.th>{{ __('ui_v2.crm.date') }}</x-v2.table.th>
            <x-v2.table.th :num="true">{{ __('ui_v2.crm.dozens') }}</x-v2.table.th>
            <x-v2.table.th :num="true">{{ __('ui_v2.crm.individual') }}</x-v2.table.th>
            <x-v2.table.th :num="true">{{ __('ui_v2.crm.amount') }}</x-v2.table.th>
            <x-v2.table.th>{{ __('ui_v2.crm.customer') }}</x-v2.table.th>
            <x-v2.table.th>{{ __('ui_v2.crm.status') }}</x-v2.table.th>
            <x-v2.table.th :num="true">{{ __('ui_v2.crm.actions') }}</x-v2.table.th>
        </x-slot:head>
        @foreach ($sales as $sale)
            @include('sales.partials.entry-row', ['sale' => $sale])
        @endforeach
    </x-v2.table>

    {{-- htmx links: a boosted page link would be answered with the bare table --}}
    <x-v2.pagination :paginator="$sales" target="#sales-table-container" swap="innerHTML" :push-url="true" :window="1" :label="__('ui_v2.crm.sales_pagination')" />
@endif
