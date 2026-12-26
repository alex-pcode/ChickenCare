<tr id="customer-{{ $customer->id }}">
    <x-v2.table.td kind="main">{{ $customer->name }}</x-v2.table.td>
    <x-v2.table.td class="crmv2-nowrap">@if ($customer->phone){{ $customer->phone }}@else<span class="crmv2-dash">—</span>@endif</x-v2.table.td>
    <x-v2.table.td class="crmv2-wide">@if ($customer->notes){{ Str::limit($customer->notes, 80) }}@else<span class="crmv2-dash">—</span>@endif</x-v2.table.td>
    <x-v2.table.td>
        <x-v2.badge :tone="$customer->is_active ? 'up' : 'neutral'">{{ $customer->is_active ? __('ui_v2.crm.customer_active') : __('ui_v2.crm.customer_inactive') }}</x-v2.badge>
    </x-v2.table.td>
    <x-v2.table.td kind="actions">
        <x-v2.link
            hx-get="{{ route('app.customers.edit-form', $customer) }}"
            hx-target="#customer-{{ $customer->id }}"
            hx-swap="outerHTML"
            :aria-label="__('ui_v2.crm.edit_customer', ['name' => $customer->name])">{{ __('ui_v2.crm.edit') }}</x-v2.link>
        @if ($customer->is_active)
            <x-v2.button variant="ghost" size="small"
                hx-delete="{{ route('app.customers.destroy', $customer) }}"
                hx-confirm="{{ __('ui_v2.crm.deactivate_title') }}"
                hx-target="closest tr"
                hx-swap="outerHTML swap:500ms"
                :aria-label="__('ui_v2.crm.deactivate_customer', ['name' => $customer->name])">{{ __('ui_v2.crm.deactivate') }}</x-v2.button>
        @endif
    </x-v2.table.td>
</tr>
