@extends('layouts.app')

@section('title', __('expenses.page.title'))

@section('content')
{{-- Parts marked data-refresh are fetched again after a save or delete (resources/js/v2-refresh.js) --}}
<div class="xv2"
    x-data="{ success: false, errors: [], rowErrors: [], submitting: false }"
    x-on:htmx:response:error="
        if (window.ChickenCare.htmx.responseOf($event).status === 422 && $event.target.closest('#expense-records')) {
            rowErrors = window.ChickenCare.htmx.extractErrors($event);
        }
    "
    x-on:htmx:before:request="if ($event.target.closest('#expense-records')) { rowErrors = []; }">
    @include('expenses.partials.hero')

    <div class="xv2-entry">
        @include('expenses.partials.banner-success')
        @include('expenses.partials.banner-errors', ['list' => 'errors'])
        @include('expenses.partials.form')
    </div>

    <div class="xv2-money">
        @include('expenses.partials.category-summary')

        <div id="category-items-panel" class="v2-card" data-refresh>
            @include('expenses.partials.category-items', ['items' => $categoryItems])
        </div>
    </div>

    <div class="xv2-trend">
        @include('expenses.partials.monthly-trend-chart')
        @include('expenses.partials.cost-per-egg-card', [
            'costPerEgg' => $stats['costPerEgg'],
            'costWindowMonths' => $stats['costWindowMonths'],
        ])
    </div>

    <div class="xv2-records">
        @include('expenses.partials.banner-errors', ['list' => 'rowErrors'])

        <div id="expense-records" data-refresh>
            @if ($expenses->isEmpty() && ! $currentCategory && ! $period && $expenses->total() === 0)
                <x-v2.card>
                    <x-v2.empty :title="__('expenses.records.empty_title')" :description="__('expenses.records.empty_description')" image="images/v2/hen-shrug-sm.webp" />
                    {{-- The add form's target has to exist before the first expense --}}
                    <table hidden><tbody id="expense-entries-body"></tbody></table>
                </x-v2.card>
            @else
                <x-v2.card :title="__('expenses.records.heading')">
                    <x-slot:actions>
                        <x-v2.period-filter id="records-period" :months="$periodMonths" :period="$period"
                            hx-get="{{ route('app.expenses.index', request()->only('category')) }}" hx-include="#records-sort, #records-dir"
                            hx-target="#records-table" hx-swap="outerHTML" hx-push-url="true" hx-sync="this:replace" hx-indicator="#records-spinner" />
                    </x-slot:actions>
                    <p id="records-spinner" class="htmx-indicator v2-muted" role="status">…</p>
                    @include('expenses.partials.records-table')
                </x-v2.card>
            @endif
        </div>
    </div>
</div>
@endsection
