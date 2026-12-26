@extends('layouts.app')

@section('title', __('ui_v2.crm.reports_title'))

@section('content')
<div class="salesv2">
    <x-v2.card>
        <form hx-get="{{ route('app.sales.reports') }}"
            hx-target="#report-content"
            hx-swap="innerHTML"
            hx-push-url="true"
            role="search"
            aria-label="{{ __('ui_v2.crm.filter_aria') }}"
            class="salesv2-filter">
            <x-v2.date name="from" :value="$report['from']->format('Y-m-d')" :label="__('ui_v2.crm.from')" />
            <x-v2.date name="to" :value="$report['to']->format('Y-m-d')" :label="__('ui_v2.crm.to')" />
            <x-v2.button type="submit" size="small">{{ __('ui_v2.crm.apply_filter') }}</x-v2.button>
        </form>
    </x-v2.card>

    <div id="report-content" role="region" aria-label="{{ __('ui_v2.crm.results_aria') }}" aria-live="polite">
        @include('sales.partials.report-results', compact('report'))
    </div>
</div>
@endsection
