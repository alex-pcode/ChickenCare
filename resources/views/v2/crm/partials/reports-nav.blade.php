{{--
    The CRM tabs and the two reports, under the panel. Part of what #crm-reports-content swaps,
    because each report has its own panel. The ids let htmx keep the focus on the link that was used.
--}}
<div class="crmr-nav">
    @include('crm.partials.tabs', ['active' => 'reports', 'swap' => false])

    <nav class="crmr-view" aria-label="{{ __('crm.reports.page_title') }}">
        @foreach (['overview' => __('crm.reports.overview'), 'customer' => __('crm.reports.per_customer')] as $id => $label)
            <a href="{{ route('app.crm.reports', ['view' => $id]) }}" class="crmr-view__item" id="crmr-view-{{ $id }}"
               hx-get="{{ route('app.crm.reports', ['view' => $id, 'partial' => 1]) }}"
               hx-target="#crm-reports-content" hx-swap="innerHTML" hx-push-url="{{ route('app.crm.reports', ['view' => $id]) }}"
               @if ($current === $id) aria-current="true" @endif>{{ $label }}</a>
        @endforeach
    </nav>
</div>
