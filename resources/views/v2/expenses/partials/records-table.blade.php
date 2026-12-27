@php
    $sort = $sort ?? 'date';
    $dir = $dir ?? 'desc';
    $url = route('app.expenses.index', request()->only('category', 'period', 'page'));
@endphp

<div id="records-table">
    {{-- The period menu sends these along, so choosing one keeps the order --}}
    <input type="hidden" id="records-sort" name="sort" value="{{ $sort }}">
    <input type="hidden" id="records-dir" name="dir" value="{{ $dir }}">

    @if ($expenses->isEmpty())
        @if ($expenses->total() > 0)
            {{-- The last row on this page was deleted: show the last page there is --}}
            @php($last = $expenses->appends(request()->only('sort', 'dir', 'category', 'period'))->url($expenses->lastPage()))
            <div hx-get="{{ $last }}" hx-trigger="load" hx-indicator="#records-spinner" hx-target="#records-table" hx-swap="outerHTML" hx-replace-url="true"></div>
        @else
            <x-v2.empty :title="__('expenses.records.filtered_empty_title')" :description="__('expenses.records.filtered_empty_description')" image="images/v2/hen-shrug-sm.webp" />
        @endif
        <table hidden><tbody id="expense-entries-body"></tbody></table>
    @else
        <x-v2.table body-id="expense-entries-body">
            <x-slot:head>
                @foreach (['date', 'category', 'description', 'amount'] as $column)
                    @php($label = __('expenses.records.columns.'.$column))
                    <x-v2.table.th :column="$column" :sort="$sort" :dir="$dir" :url="$url" :num="$column === 'amount'"
                        hx-target="#records-table" hx-swap="outerHTML" hx-push-url="true" hx-indicator="#records-spinner"
                        :aria-label="__('expenses.records.sort_by', ['label' => $label])">{{ $label }}</x-v2.table.th>
                @endforeach
                <x-v2.table.th :num="true">{{ __('expenses.records.columns.actions') }}</x-v2.table.th>
            </x-slot:head>
            @foreach ($expenses as $expense)
                @include('expenses.partials.entry-row', ['expense' => $expense])
            @endforeach
        </x-v2.table>

        <x-v2.pagination :paginator="$expenses" target="#records-table" :push-url="true" :window="1" indicator="#records-spinner"
            :query="array_filter(['sort' => $sort, 'dir' => $dir, 'category' => request('category'), 'period' => request('period')])"
            :label="__('expenses.records.pagination_aria_label')" />
    @endif
</div>
