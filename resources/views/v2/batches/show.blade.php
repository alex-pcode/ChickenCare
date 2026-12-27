@extends('layouts.app')

@section('title', $batch->batch_name)

@section('content')
@php
    $t = fn (string $key, array $replace = []) => __('ui_v2.batches.'.$key, $replace);
    $n = fn (string $key, int $count) => trans_choice('ui_v2.batches.'.$key, $count, ['count' => $count]);
    $date = fn ($d) => $d->translatedFormat('d. M Y.');
    // v1 shows diffInWeeks($past) as it comes from Carbon, which is negative
    $weeks = abs((int) now()->diffInWeeks($batch->acquisition_date));
    $laying = $batch->actual_laying_start_date;
    $today = now()->format('Y-m-d');
    $types = collect(\App\Enums\BatchEventType::cases())->mapWithKeys(fn ($case) => [$case->value => $case->icon().' '.$t('event_types.'.$case->value)])->all();
    $causes = collect(\App\Enums\DeathCause::cases())->mapWithKeys(fn ($case) => [$case->value => $t('causes.'.$case->value)])->all();
    $facts = [
        ['🐔', $t('hens'), $batch->hens_count, $laying ? $t('laying_active') : $t('not_laying_yet')],
        ['🐓', $t('roosters'), $batch->roosters_count, $t('male_birds')],
        ['🪺', $t('brooding'), $batch->brooding_count, $batch->brooding_count > 0 ? $t('currently_brooding') : $t('available_breeding')],
        ['🐥', $t('chicks'), $batch->chicks_count, $batch->chicks_count > 0 ? $t('growing_birds') : $t('no_chicks')],
    ];
    $costNote = match (true) {
        $batch->cost > 0 && $batch->initial_count > 0 => $t('per_bird', ['amount' => \App\Support\Money::usd($batch->cost / $batch->initial_count)]),
        $batch->cost > 0 => $t('no_per_bird'),
        default => $t('no_cost'),
    };
@endphp

{{-- Parts marked data-refresh are fetched again after a save (resources/js/v2-refresh.js). A rejected
    event or loss comes back as HTML, which the app would swap into the page: it is turned into an
    error instead. On window, so that it runs after the app's own handler. --}}
<div class="bv2"
    x-data="{
        eventErrors: [],
        lossErrors: [],
        which(elt) { return elt.closest('#deaths-form-region') ? 'lossErrors' : 'eventErrors' },
        // The loss form is left alone by a refresh, so only its limit follows the new count
        limit(count) {
            const input = this.$root.querySelector('#count');
            if (! input) return;
            input.max = count;
            input.placeholder = @js($t('max', ['count' => '#'])).replace('#', count);
        },
    }"
    x-on:htmx:before:request="if (window.ChickenCare.htmx.requestOf($event).verb !== 'get') $data[which(window.ChickenCare.htmx.requestOf($event).element)] = []"
    x-on:htmx:response:error.window="
        const messages = window.ChickenCare.htmx.rejectedMessages($event, ({ element }) => $root.contains(element));
        if (messages) $data[which(window.ChickenCare.htmx.requestOf($event).element)] = messages;
    "
    x-on:v2:refreshed="if ($event.target.id === 'bv2-facts') limit($event.target.querySelector('[data-current]').dataset.current)">

    <x-v2.panel :title="$batch->batch_name" class="bv2-hero">
        <x-slot:lead>
            <x-v2.button variant="quiet" size="small" icon :href="route('app.batches.index')"
                :aria-label="__('batches.actions.back_to_batches')" :title="__('batches.actions.back_to_batches')">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M11 6l-6 6 6 6"/></svg>
            </x-v2.button>
        </x-slot:lead>

        <span id="bv2-subtitle" data-refresh>{{ $batch->breed }}{{ $batch->breed && $batch->type ? ' • ' : '' }}{{ $batch->type ? $t('type_names.'.$batch->type) : '' }}</span>

        <x-slot:action>
            <x-v2.button variant="quiet" size="small" :aria-label="$t('edit_composition_label')"
                hx-get="{{ route('app.batches.composition-modal', $batch) }}" hx-target="#modal-container" hx-swap="innerHTML">{{ $t('edit_composition') }}</x-v2.button>
            <x-v2.link href="#bv2-losses">{{ $t('log_loss') }}</x-v2.link>
        </x-slot:action>

        <x-slot:facts id="bv2-facts" class="bv2-facts" :aria-label="$t('composition')" data-refresh>
            <x-v2.panel.fact :label="$t('birds_now')" class="bv2-fact--total" :data-current="$batch->current_count">
                <span class="bv2-num">{{ $batch->current_count }}</span>
            </x-v2.panel.fact>
            @foreach ($facts as [$icon, $label, $value, $note])
                <x-v2.panel.fact :label="$label" :note="$note" class="bv2-fact--kind">
                    <span class="bv2-num"><span class="bv2-icon" aria-hidden="true">{{ $icon }}</span> {{ $value }}</span>
                </x-v2.panel.fact>
            @endforeach
            <x-v2.panel.fact :label="$t('batch_age')" :note="$t('since', ['date' => $date($batch->acquisition_date)])" data-testid="batch-age-metric">
                <span class="bv2-num">{{ $n('weeks', $weeks) }}</span>
            </x-v2.panel.fact>
            <x-v2.panel.fact :label="$t('batch_cost')" :note="$costNote" data-testid="batch-cost-metric">
                <span class="bv2-num">{{ $batch->cost > 0 ? \App\Support\Money::usd($batch->cost) : $t('free') }}</span>
            </x-v2.panel.fact>
        </x-slot:facts>
    </x-v2.panel>

    {{-- Cost, acquisition date and age are in the panel, so they aren't repeated here --}}
    <x-v2.card id="bv2-details" :title="$t('details')">
        <x-slot:actions>
            <x-v2.button variant="quiet" size="small"
                hx-get="{{ route('app.batches.laying-date-modal', $batch) }}" hx-target="#modal-container" hx-swap="innerHTML"><span id="bv2-laying-label" data-refresh>{{ $t($laying ? 'edit_laying_date' : 'set_laying_date') }}</span></x-v2.button>
        </x-slot:actions>
        <dl class="bv2-details" id="bv2-details-list" data-refresh>
            <div><dt>{{ $t('age_at_acquisition') }}</dt><dd>{{ $batch->age_at_acquisition ? __('batches.age.'.$batch->age_at_acquisition->value) : '—' }}</dd></div>
            <div><dt>{{ $t('source') }}</dt><dd>{{ $batch->source ?? '—' }}</dd></div>
            <div><dt>{{ $t('started_with') }}</dt><dd>{{ $n('birds_count', (int) $batch->initial_count) }}</dd></div>
            <div><dt>{{ $t('laying_status') }}</dt><dd>{{ $laying ? $t('laying_since', ['date' => str_replace(' ', "\u{a0}", $date($laying))]) : $t('not_laying_yet') }}</dd></div>
            @if ($batch->notes)
                <div class="bv2-details__notes"><dt>{{ $t('notes') }}</dt><dd>{{ $batch->notes }}</dd></div>
            @endif
        </dl>
    </x-v2.card>

    <div class="bv2-pair">
        <div class="bv2-stack">
            <x-v2.banner type="error" x-show="eventErrors.length > 0" x-cloak>
                <div>{{ $t('errors_heading') }}</div>
                <div x-text="eventErrors.join(', ')"></div>
            </x-v2.banner>
            <x-v2.form-card :title="$t('add_event_title')" :subtitle="$t('add_event_subtitle')" :action="route('app.batches.events.store', $batch)"
                hx-post="{{ route('app.batches.events.store', $batch) }}"
                hx-target="#batch-timeline-events"
                hx-swap="beforeend"
                hx-on::finally:request="if (window.ChickenCare.htmx.responseOf(event).ok) this.reset()">
                <x-v2.form-row :cols="4">
                    <x-v2.date id="event_date" name="date" :label="$t('date')" :value="$today" :max="$today" required />
                    <x-v2.select id="event_type" name="type" :label="$t('event_type')" :options="$types" value="other" placeholder="" required />
                    <x-v2.input id="affected_count" name="affected_count" type="number" min="0" :label="$t('affected_count')" :placeholder="$t('affected_placeholder')" />
                </x-v2.form-row>
                <x-v2.input id="event_description" name="description" maxlength="500" :label="$t('description')" :placeholder="$t('description_placeholder')" required />
                <x-v2.textarea id="event_notes" name="notes" maxlength="2000" rows="3" :label="$t('notes')" :placeholder="$t('details_placeholder')" />
                <x-v2.submit class="bv2-submit" :label="$t('add_event')" :saving-label="$t('adding')" />
            </x-v2.form-card>
        </div>

        <x-v2.card id="batch-timeline" class="bv2-timeline" :title="$t('timeline')">
            {{-- Oldest first. Fetched again after a save, which puts an event with an earlier date in its place --}}
            <ol class="v2-timeline" id="batch-timeline-events" data-refresh>
                @foreach ($batch->batchEvents as $event)
                    @include('batches.partials.timeline-event-row', ['event' => $event])
                @endforeach
            </ol>
            {{-- Stays in the page and hides once there is an entry, so the first one added hides it --}}
            <p class="bv2-empty">{{ $t('timeline_empty') }}</p>
        </x-v2.card>
    </div>

    <h2 class="v2-title bv2-section" id="bv2-losses">{{ $t('deaths') }}</h2>

    @include('batches.partials.deaths-section', ['batch' => $batch])
</div>
@endsection
