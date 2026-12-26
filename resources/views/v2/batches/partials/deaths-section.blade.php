<div class="bv2-pair">
    <div class="bv2-stack">
        {{-- Outside the form's region, which a save replaces --}}
        <x-v2.banner type="error" x-show="lossErrors.length > 0" x-cloak>
            <div>{{ __('ui_v2.batches.errors_heading') }}</div>
            <div x-text="lossErrors.join(', ')"></div>
        </x-v2.banner>
        @include('batches.partials.deaths-form', ['batch' => $batch])
    </div>

    <div class="bv2-history" hx-get="{{ route('app.batches.deaths.index', $batch) }}" hx-trigger="load" hx-swap="outerHTML">
        <x-v2.card :title="__('ui_v2.batches.history')">
            <p class="bv2-empty">{{ __('ui_v2.batches.history_loading') }}</p>
        </x-v2.card>
    </div>
</div>
