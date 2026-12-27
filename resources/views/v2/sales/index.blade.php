@extends('layouts.app')

@section('title', __('ui_v2.crm.sales_title'))

@section('content')
{{-- The list is fetched again after a save or delete (resources/js/v2-refresh.js) --}}
{{-- A validation error comes back as HTML that would be swapped into the table: show its
     messages instead. The listener is on window so that it has the last word. --}}
<div class="salesv2"
    x-data="{ success: false, errors: [], rowErrors: [] }"
    x-on:htmx:response:error.window="
        const messages = window.ChickenCare.htmx.rejectedMessages($event, ({ target }) => $el.contains(target));
        if (messages) {
            window.ChickenCare.htmx.requestOf($event).element.closest('#sales-table-container') ? rowErrors = messages : errors = messages;
        }
    "
    x-on:htmx:before:request="if ($event.target.closest('#sales-table-container')) { rowErrors = []; }">
    <x-v2.banner x-show="success" x-cloak>{{ __('crm.messages.sale_recorded') }}</x-v2.banner>
    <x-v2.banner type="error" x-show="errors.length > 0" x-cloak>
        <div>{{ __('ui_v2.crm.errors_heading') }}</div>
        <div x-text="errors.join(', ')"></div>
    </x-v2.banner>

    <x-v2.form-card :title="__('ui_v2.crm.record_sale')"
        :action="route('app.sales.store')"
        hx-post="{{ route('app.sales.store') }}"
        hx-target="#sales-body"
        hx-swap="afterbegin"
        x-on:htmx:before:request="errors = []; success = false"
        x-on:htmx:finally:request="if (window.ChickenCare.htmx.responseOf($event).ok) { success = true; window.ChickenCare.htmx.resetForm($event); setTimeout(() => success = false, 3000); }">
        <x-v2.form-row :cols="4">
            <x-v2.date name="sale_date" :label="__('ui_v2.crm.date')" :value="today()->format('Y-m-d')" :max="today()->format('Y-m-d')" required />
            <x-v2.input name="total_amount" type="number" step="0.01" min="0" :label="__('ui_v2.crm.amount')" required />
            <x-v2.input name="dozen_count" type="number" min="0" :label="__('ui_v2.crm.dozens')" value="0" />
            <x-v2.input name="individual_count" type="number" min="0" :label="__('ui_v2.crm.individual')" value="0" />
        </x-v2.form-row>
        <x-v2.form-row :cols="2">
            <x-v2.select name="customer_id" :label="__('ui_v2.crm.customer')" :placeholder="__('ui_v2.crm.walk_in')"
                :options="$customers->pluck('name', 'id')->all()" />
            <label class="crmv2-check">
                <input type="checkbox" name="paid" value="1" aria-label="{{ __('ui_v2.crm.mark_sale_paid') }}">
                {{ __('ui_v2.crm.paid') }}
            </label>
        </x-v2.form-row>
        <x-v2.textarea name="notes" :label="__('ui_v2.crm.notes')" :rows="2" :placeholder="__('ui_v2.crm.sale_notes_placeholder')" />

        <x-v2.submit class="crmv2-submit"
            :label="__('ui.submit_button.default')"
            :saving-label="__('ui.submit_button.saving')"
            :saved-label="__('ui.submit_button.saved')" />
    </x-v2.form-card>

    <x-v2.banner type="error" x-show="rowErrors.length > 0" x-cloak>
        <div>{{ __('ui_v2.crm.errors_heading') }}</div>
        <div x-text="rowErrors.join(', ')"></div>
    </x-v2.banner>

    <x-v2.card>
        <div id="sales-period" class="salesv2-period" data-refresh>
            <x-v2.period-filter id="sales-period-select" :months="$periodMonths" :period="$period"
                hx-get="{{ route('app.sales.index') }}" hx-target="#sales-table-container" hx-swap="innerHTML" hx-push-url="true" hx-sync="this:replace" />
        </div>
        <div id="sales-table-container" data-refresh>
            @include('sales.partials.table', ['sales' => $sales])
        </div>
    </x-v2.card>
</div>
@endsection
