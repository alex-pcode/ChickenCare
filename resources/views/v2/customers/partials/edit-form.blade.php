{{-- data-refresh-keep: a refresh of the list must not wipe what is being typed here --}}
<tr id="customer-{{ $customer->id }}" class="v2-row--editing" data-refresh-keep>
    <x-v2.table.td kind="main">
        <input type="text" name="name" value="{{ $customer->name }}" class="v2-input" maxlength="255" required aria-label="{{ __('ui_v2.crm.name') }}">
    </x-v2.table.td>
    <x-v2.table.td>
        <input type="text" name="phone" value="{{ $customer->phone }}" class="v2-input" maxlength="50" placeholder="{{ __('ui_v2.crm.phone') }}" aria-label="{{ __('ui_v2.crm.phone') }}">
    </x-v2.table.td>
    <x-v2.table.td>
        <textarea name="notes" class="v2-input v2-input--area" rows="2" maxlength="5000" placeholder="{{ __('ui_v2.crm.notes') }}" aria-label="{{ __('ui_v2.crm.notes') }}">{{ $customer->notes }}</textarea>
    </x-v2.table.td>
    <x-v2.table.td>
        <x-v2.badge :tone="$customer->is_active ? 'up' : 'neutral'">{{ $customer->is_active ? __('ui_v2.crm.customer_active') : __('ui_v2.crm.customer_inactive') }}</x-v2.badge>
    </x-v2.table.td>
    <x-v2.table.td kind="actions">
        <x-v2.button variant="violet" size="small"
            hx-put="{{ route('app.customers.update', $customer) }}"
            hx-include="closest tr"
            hx-target="closest tr"
            hx-swap="outerHTML"
            :aria-label="__('ui_v2.crm.save_customer', ['name' => $customer->name])">{{ __('ui_v2.crm.save') }}</x-v2.button>
        <x-v2.button variant="quiet" size="small"
            hx-get="{{ route('app.customers.show-row', $customer) }}"
            hx-target="closest tr"
            hx-swap="outerHTML"
            :aria-label="__('ui_v2.crm.cancel_editing')">{{ __('ui_v2.crm.cancel') }}</x-v2.button>
    </x-v2.table.td>
</tr>
