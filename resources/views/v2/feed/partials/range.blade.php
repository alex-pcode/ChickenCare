<x-v2.segmented :label="__('ui_v2.feed.range')">
    @foreach (['3months' => '3m', '6months' => '6m', '12months' => '12m', 'all' => __('savings.periods.all')] as $value => $label)
        <x-v2.segmented.item :active="$value === '6months'"
            x-bind:aria-selected="range === '{{ $value }}' ? 'true' : 'false'"
            x-on:click.prevent="setRange('{{ $value }}')">{{ $label }}</x-v2.segmented.item>
    @endforeach
</x-v2.segmented>
