@php($when = ['date' => $sale->sale_date->translatedFormat('d. M Y.')])

<tr id="sale-{{ $sale->id }}">
    <x-v2.table.td class="crmv2-nowrap">{{ $sale->sale_date->translatedFormat('d. M Y.') }}</x-v2.table.td>
    <x-v2.table.td class="crmv2-right">{{ $sale->dozen_count }}<span class="crmv2-compact"> {{ mb_strtolower(__('ui_v2.crm.dozens')) }}</span></x-v2.table.td>
    <x-v2.table.td class="crmv2-right">{{ $sale->individual_count }}<span class="crmv2-compact"> {{ mb_strtolower(__('ui_v2.crm.individual')) }}</span></x-v2.table.td>
    <x-v2.table.td kind="num">@usd($sale->total_amount)</x-v2.table.td>
    <x-v2.table.td kind="main">{{ $sale->customer_id ? $sale->customer->name : __('ui_v2.crm.walk_in') }}</x-v2.table.td>
    <x-v2.table.td>
        <button type="button"
            class="crmv2-status v2-badge v2-badge--{{ $sale->paid ? 'up' : 'warn' }}"
            hx-patch="{{ route('app.sales.toggle-payment', $sale) }}"
            hx-target="#sale-{{ $sale->id }}"
            hx-swap="outerHTML"
            aria-label="{{ $sale->paid ? __('ui_v2.crm.mark_unpaid') : __('ui_v2.crm.mark_paid') }}">
            {{ $sale->paid ? __('ui_v2.crm.paid') : __('ui_v2.crm.unpaid') }}
        </button>
    </x-v2.table.td>
    <x-v2.table.td kind="actions">
        <x-v2.link
            hx-get="{{ route('app.sales.edit-form', $sale) }}"
            hx-target="#sale-{{ $sale->id }}"
            hx-swap="outerHTML"
            :aria-label="__('ui_v2.crm.edit_sale', $when)">{{ __('ui_v2.crm.edit') }}</x-v2.link>
        <x-v2.button variant="ghost" size="small" :icon="true"
            hx-delete="{{ route('app.sales.destroy', $sale) }}"
            hx-confirm="{{ __('ui_v2.crm.delete_sale_title') }}"
            hx-target="#sale-{{ $sale->id }}"
            hx-swap="outerHTML swap:500ms"
            :aria-label="__('ui_v2.crm.delete_sale', $when)">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
            </svg>
        </x-v2.button>
    </x-v2.table.td>
</tr>
