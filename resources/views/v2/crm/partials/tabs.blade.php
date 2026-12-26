{{--
    Sales | Customers | Reports. On the CRM page the first two swap #crm-tab-content;
    elsewhere ($swap = false) all three are links.
--}}
@php
    $swap = $swap ?? true;
    $tabs = ['quick-sale' => __('crm.tabs.quick_sale'), 'customers' => __('crm.tabs.customers')];
@endphp

<nav class="v2-tabs crmv2-tabs" aria-label="{{ __('crm.page.tabs_label') }}">
    @foreach ($tabs as $id => $label)
        <a href="{{ route('app.crm.index', ['tab' => $id]) }}" class="v2-tab"
            @if ($active === $id) aria-current="page" @endif
            @if ($swap)
                hx-get="{{ route('app.crm.index', ['tab' => $id]) }}"
                hx-target="#crm-tab-content" hx-swap="innerHTML" hx-push-url="true"
                x-data
                x-on:htmx:before-request="$el.parentElement.querySelectorAll('.v2-tab').forEach((tab) => tab.removeAttribute('aria-current')); $el.setAttribute('aria-current', 'page')"
            @endif>{{ $label }}</a>
    @endforeach
    <a href="{{ route('app.crm.reports') }}" class="v2-tab" @if ($active === 'reports') aria-current="page" @endif>{{ __('crm.tabs.reports') }}</a>
</nav>
