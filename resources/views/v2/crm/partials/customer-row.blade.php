<tr id="crm-customer-{{ $customer->id }}" class="crmv2-customer">
    <x-v2.table.td kind="main">{{ $customer->name }}</x-v2.table.td>
    <x-v2.table.td class="crmv2-customer__phone">
        @if (filled($customer->phone))
            <strong class="crmv2-compact">{{ __('crm.customers.table.phone') }}</strong>
            {{ $customer->phone }}
        @else
            <span class="crmv2-dash">—</span>
        @endif
    </x-v2.table.td>
    <x-v2.table.td class="crmv2-customer__notes">
        @if (filled($customer->notes))
            @php($preview = Str::limit($customer->notes, 60))
            @if ($preview !== $customer->notes)
                <details>
                    <summary>
                        <strong class="crmv2-compact">{{ __('crm.customers.table.notes') }}</strong>
                        <span>{{ $preview }}</span>
                    </summary>
                    <div>{{ $customer->notes }}</div>
                </details>
            @else
                <strong class="crmv2-compact">{{ __('crm.customers.table.notes') }}</strong>
                {{ $customer->notes }}
            @endif
        @else
            <span class="crmv2-dash">—</span>
        @endif
    </x-v2.table.td>
    <x-v2.table.td class="crmv2-nowrap"><span class="crmv2-compact">{{ __('crm.customers.table.added') }} </span>{{ $customer->created_at->translatedFormat('d. M Y.') }}</x-v2.table.td>
    <x-v2.table.td kind="actions">
        <button type="button" class="v2-link"
            x-on:click="openEditForm({{ json_encode(['id' => $customer->id, 'name' => $customer->name, 'phone' => $customer->phone, 'notes' => $customer->notes]) }})"
            aria-label="{{ __('crm.customers.actions.edit_aria_label', ['name' => $customer->name]) }}">{{ __('crm.customers.actions.edit_title') }}</button>
        {{-- First click arms, the second deletes: the words appear only once it is armed --}}
        <button type="button" class="v2-btn v2-btn--ghost v2-btn--icon crmv2-delete"
            x-bind:class="deleteArmed === {{ $customer->id }} ? 'crmv2-delete--armed' : ''"
            x-on:click="armDelete({{ $customer->id }})"
            aria-label="{{ __('crm.customers.actions.delete_aria_label', ['name' => $customer->name]) }}"
            x-bind:aria-label="deleteArmed === {{ $customer->id }} ? @js(__('crm.customers.actions.confirm_delete')) : @js(__('crm.customers.actions.delete_aria_label', ['name' => $customer->name]))">
            <span x-show="deleteArmed !== {{ $customer->id }}">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
            </svg>
            </span>
            <span x-show="deleteArmed === {{ $customer->id }}" x-cloak>{{ __('crm.customers.actions.confirm_delete') }}</span>
        </button>
    </x-v2.table.td>
</tr>
