@php($when = ['date' => $expense->date->translatedFormat('d. M Y.')])

{{-- data-refresh-keep: a refresh of the list must not wipe what is being typed here --}}
<tr id="expense-{{ $expense->id }}" class="v2-row--editing" data-refresh-keep>
    <x-v2.table.td>
        <input type="date" name="date" value="{{ $expense->date->format('Y-m-d') }}" max="{{ now()->format('Y-m-d') }}" class="v2-input" aria-label="{{ __('expenses.records.columns.date') }}" required>
    </x-v2.table.td>
    <x-v2.table.td>
        <select name="category" class="v2-input v2-input--select" aria-label="{{ __('expenses.records.columns.category') }}" required>
            @foreach (\App\Enums\ExpenseCategory::cases() as $category)
                <option value="{{ $category->value }}" @selected((string) $expense->category === $category->value)>{{ $category->label() }}</option>
            @endforeach
        </select>
    </x-v2.table.td>
    <x-v2.table.td kind="main">
        <input type="text" name="description" value="{{ $expense->description }}" class="v2-input" maxlength="500" aria-label="{{ __('expenses.records.columns.description') }}" required>
    </x-v2.table.td>
    <x-v2.table.td kind="num">
        <input type="number" name="amount" value="{{ $expense->amount }}" class="v2-input xv2-amount-input" step="0.01" min="0" aria-label="{{ __('expenses.records.columns.amount') }}" required>
    </x-v2.table.td>
    <x-v2.table.td kind="actions">
        <x-v2.button variant="violet" size="small"
            hx-put="{{ route('app.expenses.update', $expense) }}"
            hx-indicator="#records-spinner"
            hx-include="closest tr"
            hx-target="closest tr"
            hx-swap="outerHTML"
            :aria-label="__('expenses.actions.save_aria_label', $when)">{{ __('expenses.actions.save') }}</x-v2.button>
        <x-v2.button variant="quiet" size="small"
            hx-get="{{ route('app.expenses.show-row', $expense) }}"
            hx-indicator="#records-spinner"
            hx-target="closest tr"
            hx-swap="outerHTML"
            :aria-label="__('expenses.actions.cancel_aria_label')">{{ __('expenses.actions.cancel') }}</x-v2.button>
    </x-v2.table.td>
</tr>
