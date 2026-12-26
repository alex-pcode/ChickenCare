{{-- data-refresh-keep: a refresh of the list must not wipe what is being typed here --}}
<tr id="sale-{{ $sale->id }}" class="v2-row--editing" data-refresh-keep>
    <x-v2.table.td>
        <span class="crmv2-compact" aria-hidden="true">{{ __('ui_v2.crm.date') }}</span>
        <input type="date" name="sale_date" value="{{ $sale->sale_date->format('Y-m-d') }}" max="{{ today()->format('Y-m-d') }}" class="v2-input" required aria-label="{{ __('ui_v2.crm.sale_date_aria') }}">
    </x-v2.table.td>
    <x-v2.table.td>
        <span class="crmv2-compact" aria-hidden="true">{{ __('ui_v2.crm.dozens') }}</span>
        <input type="number" name="dozen_count" value="{{ $sale->dozen_count }}" class="v2-input crmv2-count" min="0" aria-label="{{ __('ui_v2.crm.dozen_aria') }}">
    </x-v2.table.td>
    <x-v2.table.td>
        <span class="crmv2-compact" aria-hidden="true">{{ __('ui_v2.crm.individual') }}</span>
        <input type="number" name="individual_count" value="{{ $sale->individual_count }}" class="v2-input crmv2-count" min="0" aria-label="{{ __('ui_v2.crm.individual_aria') }}">
    </x-v2.table.td>
    <x-v2.table.td kind="num">
        <span class="crmv2-compact" aria-hidden="true">{{ __('ui_v2.crm.amount') }}</span>
        <input type="number" name="total_amount" value="{{ $sale->total_amount }}" class="v2-input" min="0" step="0.01" required aria-label="{{ __('ui_v2.crm.total_aria') }}">
    </x-v2.table.td>
    <x-v2.table.td kind="main">
        <span class="crmv2-compact" aria-hidden="true">{{ __('ui_v2.crm.customer') }}</span>
        <select name="customer_id" class="v2-input v2-input--select" aria-label="{{ __('ui_v2.crm.customer') }}">
            <option value="">{{ __('ui_v2.crm.walk_in') }}</option>
            @foreach ($customers as $customer)
                <option value="{{ $customer->id }}" @selected($sale->customer_id == $customer->id)>{{ $customer->name }}</option>
            @endforeach
        </select>
    </x-v2.table.td>
    <x-v2.table.td>
        <label class="crmv2-check">
            <input type="checkbox" name="paid" value="1" @checked($sale->paid) aria-label="{{ __('ui_v2.crm.paid_aria') }}">
            {{ __('ui_v2.crm.paid') }}
        </label>
    </x-v2.table.td>
    <x-v2.table.td kind="actions">
        <x-v2.button variant="violet" size="small"
            hx-put="{{ route('app.sales.update', $sale) }}"
            hx-include="closest tr"
            hx-target="closest tr"
            hx-swap="outerHTML"
            :aria-label="__('ui_v2.crm.save_sale')">{{ __('ui_v2.crm.save') }}</x-v2.button>
        <x-v2.button variant="quiet" size="small"
            hx-get="{{ route('app.sales.show-row', $sale) }}"
            hx-target="closest tr"
            hx-swap="outerHTML"
            :aria-label="__('ui_v2.crm.cancel_editing')">{{ __('ui_v2.crm.cancel') }}</x-v2.button>
    </x-v2.table.td>
</tr>
