@php($t = fn (string $key, array $replace = []) => __('ui_v2.batches.'.$key, $replace))

<x-v2.dialog id="flock-modal" :title="$t($batch->actual_laying_start_date ? 'edit_laying_date' : 'set_date_title')" size="sm">
    @if (in_array($batch->type, ['hens', 'mixed']))
        <p>{{ $t('laying_question') }}</p>
    @else
        <p class="bv2-warn">{{ $t('laying_unusual', ['type' => mb_strtolower($t('type_names.'.$batch->type))]) }}</p>
    @endif

    <form id="laying-date-form" class="v2-form bv2-laying"
        hx-patch="{{ route('app.batches.laying-date', $batch) }}"
        hx-swap="none"
        x-data="{ errors: [] }"
        x-on:htmx:before:request="errors = []"
        x-on:htmx:response:error.window="
            const messages = window.ChickenCare.htmx.rejectedMessages($event, ({ element }) => element === $root);
            if (messages) errors = messages;
        ">
        @csrf
        @method('PATCH')

        <x-v2.banner type="error" x-show="errors.length > 0" x-cloak>
            <div>{{ $t('errors_heading') }}</div>
            <div x-text="errors.join(', ')"></div>
        </x-v2.banner>

        <x-v2.date name="actual_laying_start_date" :label="$t('laying_start_date')" :value="$batch->actual_laying_start_date?->format('Y-m-d')" :max="now()->format('Y-m-d')" :hint="$t('laying_hint')" />
    </form>

    <x-slot:actions>
        <x-v2.button variant="quiet" size="small" x-on:click="close()">{{ $t('cancel') }}</x-v2.button>
        <x-v2.button variant="violet" size="small" type="submit" form="laying-date-form">{{ $t('set_date') }}</x-v2.button>
    </x-slot:actions>
</x-v2.dialog>
