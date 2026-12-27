<x-v2.form-card
    :title="__('expenses.form.title')"
    :subtitle="__('expenses.form.subtitle')"
    method="POST"
    action="{{ route('app.expenses.store') }}"
    hx-post="{{ route('app.expenses.store') }}"
    hx-target="#expense-entries-body"
    hx-swap="afterbegin"
    data-offline-queue="expenses"
    :hx-headers="json_encode(['Accept' => 'application/json'])"
    x-on:htmx:before:request="submitting = true; errors = []; success = false"
    x-on:htmx:finally:request="submitting = false; if (window.ChickenCare.htmx.responseOf($event).ok) { success = true; window.ChickenCare.htmx.resetForm($event); setTimeout(() => success = false, 3000); }"
    x-on:htmx:response:error="errors = window.ChickenCare.htmx.extractErrors($event)">
    <x-v2.form-row :cols="4">
        <x-v2.date name="date" :label="__('expenses.form.fields.date')" :value="now()->format('Y-m-d')" :max="now()->format('Y-m-d')" required />
        <x-v2.select name="category" :label="__('expenses.form.fields.category')"
            :options="collect(\App\Enums\ExpenseCategory::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])->all()"
            value="Birds" placeholder="" required />
        <x-v2.input name="amount" :label="__('expenses.form.fields.amount')" type="number" :placeholder="__('expenses.form.placeholders.amount')" step="0.01" min="0" required />
    </x-v2.form-row>

    <x-v2.input name="description" :label="__('expenses.form.fields.description')" :placeholder="__('expenses.form.placeholders.description')" required />

    <x-v2.submit class="xv2-submit"
        :label="__('expenses.form.submit')"
        :saving-label="__('ui.submit_button.saving')"
        :saved-label="__('ui.submit_button.saved')" />
</x-v2.form-card>
