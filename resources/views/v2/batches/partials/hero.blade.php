@php($title = new \Illuminate\Support\HtmlString(
    '<span class="d-none-mobile">'.e(__('batches.hero.title')).'</span>'
    .'<span class="d-only-mobile">'.e(__('batches.hero.title_short')).'</span>'
))

<x-v2.panel :title="$title" image="images/flock-batches-icon.webp" :alt="__('batches.hero.image_alt')">
    <span class="d-none-mobile">{{ __('batches.hero.detail') }}</span>
    <span class="d-only-mobile">{{ __('batches.hero.detail_short') }}</span>
    <x-slot:action>
        <x-v2.button :href="route('app.batches.create')">{{ __('batches.actions.add_batch') }}</x-v2.button>
    </x-slot:action>

    {{-- Active batches only, whatever the list below is filtered to --}}
    @if (($activeTotals?->batches ?? 0) > 0)
        <x-slot:facts id="bl2-facts" data-refresh>
            <x-v2.panel.fact :label="__('ui_v2.batches.active_batches')" :value="number_format($activeTotals->batches)" />
            <x-v2.panel.fact :label="__('ui_v2.batches.birds')" :value="number_format($activeTotals->birds)" />
            @foreach (['hens' => '🐔', 'brooding' => '🪺', 'roosters' => '🐓', 'chicks' => '🐥'] as $kind => $icon)
                <x-v2.panel.fact :label="__('ui_v2.batches.'.$kind)">
                    <span class="bl2-icon" aria-hidden="true">{{ $icon }}</span> {{ number_format($activeTotals->{$kind}) }}
                </x-v2.panel.fact>
            @endforeach
        </x-slot:facts>
    @endif
</x-v2.panel>
