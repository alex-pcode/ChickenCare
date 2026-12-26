@extends('layouts.app')

@section('title', __('flock.page.title'))

@section('content')
@php
    use Illuminate\Support\HtmlString;

    $recount = match (true) {
        ! $lastRecount => 'no_recount',
        $daysSinceLastRecount <= 30 => 'up_to_date',
        $daysSinceLastRecount <= 60 => 'due_soon',
        default => 'overdue',
    };
    $counted = $lastRecount?->affected_birds ?? '—';
    $title = new HtmlString(
        '<span id="fv2-title" data-refresh>'
        .'<span class="d-none-mobile">'.e(__('flock.hero.status.'.$recount.'_title')).'</span>'
        .'<span class="d-only-mobile">'.e(__('flock.hero.status.'.$recount.'_short', ['count' => $counted])).'</span>'
        .'</span>'
    );
@endphp

{{-- Parts marked data-refresh are fetched again after a save or delete (resources/js/v2-refresh.js).
    A rejected event comes back as HTML, which the app would swap over the timeline: it is turned into an
    error instead. On window, so that it runs after the app's own handler. --}}
<div class="fv2"
    x-data="{ errors: [] }"
    x-on:htmx:before-request="errors = []"
    x-on:htmx:before-swap.window="if ($event.detail.xhr.status === 422 && $root.contains($event.detail.requestConfig.elt)) { $event.detail.shouldSwap = false; $event.detail.isError = true }"
    x-on:htmx:response-error="if ($event.detail.xhr.status === 422) { errors = [...new DOMParser().parseFromString($event.detail.xhr.responseText, 'text/html').querySelectorAll('.form-error')].map((line) => line.textContent) }">
    <div class="fv2-top">
        {{-- Only the text and figures refresh, so the illustration doesn't replay its entrance --}}
        <x-v2.panel :title="$title" image="images/chickens-on-a-farm.webp" :alt="__('flock.hero.image_alt')">
            <span id="fv2-status" data-refresh>
                @if ($recount === 'no_recount')
                    <span class="d-none-mobile">{{ __('flock.hero.status.no_recount_detail') }}</span>
                    @if ($overviewStats['totalBirds'] > 0)
                        <span class="fv2-expected">{{ __('flock.hero.status.no_recount_expected', ['count' => $overviewStats['totalBirds']]) }}</span>
                    @endif
                @else
                    <span class="d-none-mobile">{{ match ($recount) {
                        'up_to_date' => __('flock.hero.status.up_to_date_detail', [
                            'count' => $counted,
                            'birds' => __('flock.hero.status.'.(($lastRecount->affected_birds ?? 0) === 1 ? 'bird' : 'birds')),
                            'date' => $lastRecount->date->translatedFormat('d. M Y'),
                        ]),
                        'due_soon' => __('flock.hero.status.due_soon_detail', ['ago' => $lastRecount->date->diffForHumans()]),
                        default => __('flock.hero.status.overdue_detail', ['date' => $lastRecount->date->translatedFormat('d. M Y')]),
                    } }}</span>
                @endif
            </span>

            @if ($batches->isNotEmpty())
                <x-slot:action>
                    <x-v2.button variant="quiet" size="small" :href="route('app.batches.index')">{{ __('flock.overview.manage_batches') }}</x-v2.button>
                </x-slot:action>
            @endif

            <x-slot:band>
                <div id="flock-overview-container" data-refresh>
                    @include('flock.partials.flock-overview')
                </div>
                <div id="fv2-recount" data-refresh>
                    @if ($lastRecount && $lastRecount->affected_birds && $overviewStats['totalBirds'] > 0)
                        <x-v2.comparison bare
                            :title="__('flock.hero.comparison.title')"
                            :before="['value' => $lastRecount->affected_birds, 'label' => __('flock.hero.comparison.recount_label')]"
                            :after="['value' => $overviewStats['totalBirds'], 'label' => __('flock.hero.comparison.system_label')]" />
                    @endif
                </div>
            </x-slot:band>
        </x-v2.panel>

        <div class="fv2-entry">
            <x-v2.banner type="error" x-show="errors.length > 0" x-cloak>
                <div>{{ __('ui_v2.flock.errors_heading') }}</div>
                <div x-text="errors.join(', ')"></div>
            </x-v2.banner>
            <div id="event-form-container">
                @include('flock.partials.event-form', ['mode' => 'create', 'flockEvent' => null])
            </div>
        </div>
    </div>

    <x-v2.card :title="__('flock.sections.timeline')">
        <div id="events-timeline" data-refresh>
            @include('flock.partials.timeline')
        </div>
    </x-v2.card>
</div>
@endsection
