@php
    $min = now()->subDays(90)->format('Y-m-d');
    $max = now()->format('Y-m-d');
    // The old eggs page loads this into its own box, everything else into #modal-container
    $container = request()->header('HX-Target') === 'backfill-modal' ? 'backfill-modal' : 'modal-container';
@endphp

<x-v2.dialog id="backfill-dialog" :title="__('eggs.backfill.modal_title')" :container="$container">
    <p class="v2-muted">{{ __('eggs.backfill.description') }}</p>

    {{-- A rejected request lands in #backfill-errors; a saved one redirects --}}
    <form class="v2-form av2-backfill" hx-post="{{ route('app.eggs.backfill') }}" hx-target="#backfill-errors" hx-swap="innerHTML"
        x-data="{ start: '{{ now()->subDays(7)->format('Y-m-d') }}' }">
        @csrf

        <div id="backfill-errors" class="av2-backfill__errors"></div>

        <x-v2.form-row>
            <x-v2.date name="start_date" id="backfill_start_date" :label="__('eggs.backfill.start_date_label')"
                x-model="start" :value="now()->subDays(7)->format('Y-m-d')" :min="$min" :max="$max" required />
            <x-v2.date name="end_date" id="backfill_end_date" :label="__('eggs.backfill.end_date_label')"
                x-bind:min="start || '{{ $min }}'" :value="$max" :max="$max" required />
        </x-v2.form-row>

        <x-v2.input type="number" name="average" id="backfill_average" :label="__('eggs.backfill.average_label')"
            :hint="__('eggs.backfill.average_hint')" min="0" max="1000" step="1" placeholder="10" required />

        <div class="v2-dialog__actions">
            <x-v2.button variant="quiet" size="small" x-on:click="close()">{{ __('eggs.backfill.cancel') }}</x-v2.button>
            <x-v2.button type="submit" size="small">{{ __('eggs.backfill.save') }}</x-v2.button>
        </div>
    </form>
</x-v2.dialog>
