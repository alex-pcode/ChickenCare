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
</x-v2.panel>
