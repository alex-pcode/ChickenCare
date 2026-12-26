@extends('layouts.app')

@section('title', __('crm.reports.page_title'))

@section('content')
<div class="crmr">
    <div class="crmr-nav">
        @include('crm.partials.tabs', ['active' => 'reports', 'swap' => false])

        {{-- The current link follows the address, after htmx has saved the page it is leaving --}}
        <nav class="crmr-view" aria-label="{{ __('crm.reports.page_title') }}"
             x-data
             x-on:htmx:pushed-into-history.window="
                const view = new URLSearchParams(location.search).get('view') === 'customer' ? 'customer' : 'overview';
                $el.querySelectorAll('a').forEach((link) => link.dataset.view === view ? link.setAttribute('aria-current', 'true') : link.removeAttribute('aria-current'));
             ">
            @foreach (['overview' => __('crm.reports.overview'), 'customer' => __('crm.reports.per_customer')] as $view => $label)
                <a href="{{ route('app.crm.reports', ['view' => $view]) }}" class="crmr-view__item" data-view="{{ $view }}"
                   hx-get="{{ route('app.crm.reports', ['view' => $view, 'partial' => 1]) }}"
                   hx-target="#crm-reports-content" hx-swap="innerHTML" hx-push-url="{{ route('app.crm.reports', ['view' => $view]) }}"
                   @if (($reportView === 'customer' ? 'customer' : 'overview') === $view) aria-current="true" @endif>{{ $label }}</a>
            @endforeach
        </nav>
    </div>

    <div id="crm-reports-content">
        @include($reportView === 'customer' ? 'crm.partials.tab-reports-customer' : 'crm.partials.tab-reports-overview')
    </div>
</div>
@endsection
