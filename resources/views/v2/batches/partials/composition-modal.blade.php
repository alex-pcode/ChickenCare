@php
    $t = fn (string $key, array $replace = []) => __('ui_v2.batches.'.$key, $replace);
    $typeNames = __('ui_v2.batches.type_names');
@endphp

<x-v2.dialog id="flock-modal" :title="$t('edit_composition')">
    <p class="bv2-warn">{{ $t('composition_warning') }}</p>

    {{-- A rejected save keeps the dialog: the app would otherwise swap the answer in --}}
    <form id="composition-form" class="v2-form bv2-counts"
        hx-patch="{{ route('app.batches.composition', $batch) }}"
        hx-swap="none"
        x-data="{
            errors: [],
            hens: {{ (int) $batch->hens_count }},
            brooding: {{ (int) $batch->brooding_count }},
            roosters: {{ (int) $batch->roosters_count }},
            chicks: {{ (int) $batch->chicks_count }},
            get total() { return (+this.hens || 0) + (+this.brooding || 0) + (+this.roosters || 0) + (+this.chicks || 0); },
            get batchType() {
                const hens = (+this.hens || 0) + (+this.brooding || 0);
                if (hens > 0 && ! +this.roosters && ! +this.chicks) return 'hens';
                if (+this.roosters > 0 && ! hens && ! +this.chicks) return 'roosters';
                if (+this.chicks > 0 && ! hens && ! +this.roosters) return 'chicks';
                return 'mixed';
            },
        }"
        x-on:htmx:before-request="errors = []"
        x-on:htmx:before-swap.window="if ($event.detail.xhr.status === 422 && $event.detail.requestConfig.elt === $root) {
            $event.detail.shouldSwap = false;
            $event.detail.isError = true;
            errors = [...new DOMParser().parseFromString($event.detail.xhr.responseText, 'text/html').querySelectorAll('.form-error')].map((line) => line.textContent);
        }">
        @csrf
        @method('PATCH')

        <x-v2.banner type="error" x-show="errors.length > 0" x-cloak>
            <div>{{ $t('errors_heading') }}</div>
            <div x-text="errors.join(', ')"></div>
        </x-v2.banner>

        <div class="bv2-counts__grid">
            <x-v2.input name="hens_count" type="number" min="0" :label="$t('hens')" :value="$batch->hens_count" x-model="hens" />
            <x-v2.input name="brooding_count" type="number" min="0" :label="$t('brooding_hens')" :value="$batch->brooding_count" x-model="brooding" />
            <x-v2.input name="roosters_count" type="number" min="0" :label="$t('roosters')" :value="$batch->roosters_count" x-model="roosters" />
            <x-v2.input name="chicks_count" type="number" min="0" :label="$t('chicks')" :value="$batch->chicks_count" x-model="chicks" />
        </div>

        <div class="bv2-preview" x-show="total > 0">
            <h3>{{ $t('updated_composition') }}</h3>
            <p><strong x-text="@js($t('composition_total', ['count' => '#'])).replace('#', total)"></strong></p>
            <p x-text="@js($t('recalculated', ['type' => '#'])).replace('#', @js($typeNames)[batchType])"></p>
        </div>
    </form>

    <x-slot:actions>
        <x-v2.button variant="quiet" size="small" x-on:click="close()">{{ $t('cancel') }}</x-v2.button>
        <x-v2.button variant="violet" size="small" type="submit" form="composition-form">{{ $t('save_composition') }}</x-v2.button>
    </x-slot:actions>
</x-v2.dialog>
