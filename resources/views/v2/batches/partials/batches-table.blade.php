@php($url = route('app.batches.index', array_merge(request()->query(), ['page' => 1])))

<div id="batches-list-region"
    hx-get="{{ route('app.batches.index', request()->query()) }}"
    hx-trigger="flock:changed from:body"
    hx-target="#batches-list-region"
    hx-swap="outerHTML"
    hx-sync="this:replace">
    <x-v2.card>
        @if ($batches->count() === 0)
            <x-v2.empty
                :title="__('batches.table.empty_title')"
                :description="__('batches.table.empty_description')"
                image="images/v2/hen-shrug-sm.webp"
                :action="route('app.batches.create')"
                :action-label="__('batches.table.empty_action')" />
        @else
            <p class="v2-muted bl2-hint">{{ __('batches.table.hint') }}</p>

            <x-v2.table class="bl2-table">
                <x-slot:head>
                    @foreach (['batch_name', 'current_count', 'status', 'initial_count', 'acquisition_date', 'source', 'laying_since'] as $column)
                        @if (in_array($column, ['status', 'laying_since'], true))
                            <x-v2.table.th>{{ __('batches.table.columns.'.$column) }}</x-v2.table.th>
                        @else
                            <x-v2.table.th :column="$column" :sort="$sort" :dir="$dir" :url="$url"
                                :num="in_array($column, ['current_count', 'initial_count'], true)"
                                :class="in_array($column, ['initial_count', 'source'], true) ? 'bl2-extra' : null"
                                hx-target="#batches-list-region" hx-swap="outerHTML" hx-push-url="true" hx-sync="#batches-list-region:replace">{{ __('batches.table.columns.'.$column) }}</x-v2.table.th>
                        @endif
                    @endforeach
                </x-slot:head>

                @foreach ($batches as $batch)
                    @php($canLay = in_array($batch->type, ['hens', 'mixed'], true))
                    {{-- The whole row opens the batch for a mouse; the name is the link for everyone else --}}
                    <tr id="batch-row-{{ $batch->id }}" class="bl2-row"
                        onclick="if (! event.target.closest('a, button')) { window.location = '{{ route('app.batches.show', $batch) }}' }">
                        <x-v2.table.td kind="main">
                            <a href="{{ route('app.batches.show', $batch) }}" class="v2-link" hx-boost="false"
                                aria-label="{{ __('batches.table.aria.view_details', ['batch' => $batch->batch_name]) }}">{{ $batch->batch_name }}</a>
                            <span class="bl2-breed">{{ $batch->breed }}</span>
                        </x-v2.table.td>
                        <x-v2.table.td kind="num">{{ $batch->current_count }}</x-v2.table.td>
                        <x-v2.table.td :class="$batch->actual_laying_start_date || $canLay ? 'bl2-status' : 'bl2-status bl2-status--none'">
                            @if ($batch->actual_laying_start_date !== null)
                                <x-v2.badge tone="up">{{ __('batches.table.status.laying') }}</x-v2.badge>
                            @elseif ($canLay)
                                <x-v2.badge tone="warn">{{ __('batches.table.status.not_laying') }}</x-v2.badge>
                            @else
                                <span class="v2-muted">—</span>
                            @endif
                        </x-v2.table.td>
                        <x-v2.table.td class="v2-cell--count bl2-extra">{{ $batch->initial_count }}</x-v2.table.td>
                        <x-v2.table.td class="bl2-date bl2-acquired" data-label="{{ __('batches.table.columns.acquisition_date') }}">{{ $batch->acquisition_date->translatedFormat('d. M Y.') }}</x-v2.table.td>
                        <x-v2.table.td class="bl2-extra">{{ $batch->source ?: '—' }}</x-v2.table.td>
                        <x-v2.table.td class="bl2-laying">
                            @if ($batch->actual_laying_start_date)
                                <span class="bl2-date bl2-since" data-label="{{ __('batches.table.columns.laying_since') }}">{{ $batch->actual_laying_start_date->translatedFormat('d. M Y.') }}</span>
                            @elseif ($canLay)
                                <span class="v2-muted">{{ __('batches.table.not_set') }}</span>
                            @else
                                <span class="v2-muted">—</span>
                            @endif
                            <x-v2.button variant="ghost" size="small" :icon="true"
                                hx-get="{{ route('app.batches.laying-date-modal', $batch) }}"
                                hx-sync="#batches-list-region:replace"
                                hx-target="#modal-container"
                                hx-swap="innerHTML"
                                :title="__('batches.table.edit_laying_date')"
                                :aria-label="__('batches.table.aria.edit_laying_date', ['batch' => $batch->batch_name])">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                                </svg>
                            </x-v2.button>
                        </x-v2.table.td>
                    </tr>
                @endforeach
            </x-v2.table>

            <x-v2.pagination :paginator="$batches" target="#batches-list-region" :push-url="true" :window="1" sync="#batches-list-region:replace" />
        @endif
    </x-v2.card>
</div>
