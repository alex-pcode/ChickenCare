@php
    $t = fn (string $key, array $replace = []) => __('ui_v2.batches.'.$key, $replace);
    $currentSort = $sort ?? 'date';
    $currentDir = $dir ?? 'desc';
    $url = route('app.batches.deaths.index', $batch);
@endphp

{{-- Sorting and paging stay in the card. v1 also put the card's own address in the address bar,
    which opens a bare table on reload, so no hx-push-url here. --}}
<x-v2.card id="deaths-history-region" class="bv2-history" :title="$t('history')"
    hx-get="{{ route('app.batches.deaths.index', ['batch' => $batch, 'sort' => $currentSort, 'dir' => $currentDir]) }}"
    hx-trigger="flock:changed from:body"
    hx-target="#deaths-history-region"
    hx-swap="outerHTML">
    @if ($records->count() === 0)
        <x-v2.empty :title="$t('history_empty_title')" :description="$t('history_empty')" />
    @else
        <x-v2.table>
            <x-slot:head>
                <x-v2.table.th column="date" :sort="$currentSort" :dir="$currentDir" :url="$url" hx-target="#deaths-history-region" hx-swap="outerHTML">{{ $t('date') }}</x-v2.table.th>
                <x-v2.table.th column="count" :sort="$currentSort" :dir="$currentDir" :url="$url" num hx-target="#deaths-history-region" hx-swap="outerHTML">{{ $t('birds_lost') }}</x-v2.table.th>
                <x-v2.table.th>{{ $t('cause') }}</x-v2.table.th>
                <x-v2.table.th>{{ $t('description') }}</x-v2.table.th>
            </x-slot:head>
            @foreach ($records as $record)
                @php
                    $cause = $record->cause instanceof \App\Enums\DeathCause
                        ? $record->cause
                        : \App\Enums\DeathCause::tryFrom($record->cause) ?? \App\Enums\DeathCause::Unknown;
                @endphp
                <tr>
                    <x-v2.table.td class="bv2-date">{{ $record->date->translatedFormat('d. M Y.') }}</x-v2.table.td>
                    <x-v2.table.td kind="num" class="bv2-lost">{{ $record->count }}</x-v2.table.td>
                    <x-v2.table.td><x-v2.badge>{{ $t('causes.'.$cause->value) }}</x-v2.badge></x-v2.table.td>
                    <x-v2.table.td kind="main" title="{{ $record->description }}">{{ \Illuminate\Support\Str::limit($record->description, 50) }}</x-v2.table.td>
                </tr>
            @endforeach
        </x-v2.table>
        <x-v2.pagination :paginator="$records" target="#deaths-history-region" />
    @endif
</x-v2.card>
