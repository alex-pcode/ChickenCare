@php
    $sort = $sort ?? 'opened_date';
    $dir = $dir ?? 'desc';
    $url = route('app.feed.index', request()->only('page'));
@endphp

<div id="feed-records-table">
    @if ($feeds->isEmpty())
        @if ($feeds->total() > 0)
            {{-- The last row on this page was deleted: show the last page there is --}}
            <div hx-get="{{ $feeds->appends(['sort' => $sort, 'dir' => $dir])->url($feeds->lastPage()) }}" hx-trigger="load" hx-indicator="#feed-spinner" hx-target="#feed-records-table" hx-swap="outerHTML" hx-replace-url="true"></div>
        @else
            <x-v2.empty :title="__('feed.records.filtered_empty_title')" :description="__('feed.records.filtered_empty_description')" image="images/v2/hen-shrug-sm.webp" />
        @endif
        <table hidden><tbody id="feed-entries-body"></tbody></table>
    @else
        <x-v2.table body-id="feed-entries-body">
            <x-slot:head>
                @foreach (['brand', 'feed_type', 'quantity', 'total_cost', 'opened_date'] as $column)
                    @php($label = __('feed.records.columns.'.$column))
                    <x-v2.table.th :column="$column" :sort="$sort" :dir="$dir" :url="$url" :num="$column === 'total_cost'"
                        hx-target="#feed-records-table" hx-swap="outerHTML" hx-push-url="true" hx-indicator="#feed-spinner"
                        :aria-label="__('feed.records.sort_by', ['label' => $label])">{{ $label }}</x-v2.table.th>
                @endforeach
                <x-v2.table.th :num="true">{{ __('feed.records.columns.actions') }}</x-v2.table.th>
            </x-slot:head>
            @foreach ($feeds as $feed)
                @include('feed.partials.entry-row', ['feed' => $feed])
            @endforeach
        </x-v2.table>

        <x-v2.pagination :paginator="$feeds" target="#feed-records-table" :push-url="true" :window="1" indicator="#feed-spinner"
            :query="['sort' => $sort, 'dir' => $dir]"
            :label="__('feed.records.pagination_aria_label')" />
    @endif
</div>
