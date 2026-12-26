<x-v2.card class="xf2-chart" :title="__('feed.charts.title')" :subtitle="__('feed.charts.subtitle')"
    x-show="loaded && stats.feedCycles > 0 && stats.trends.length > 0" x-cloak>
    <x-slot:actions>
        @include('feed.partials.range')
    </x-slot:actions>

    {{-- Phone: the last 6 months, cost per bird only --}}
    <div class="xf2-chart__wrap xf2-chart__wrap--phone">
        <canvas x-ref="mobileChart" data-kind="phone" role="img" aria-label="{{ __('feed.charts.mobile_aria') }}"></canvas>
    </div>

    {{-- Wider: every month, with total cost and flock size --}}
    <div class="xf2-chart__wrap xf2-chart__wrap--wide">
        <canvas x-ref="desktopChart" data-kind="wide" role="img" aria-label="{{ __('feed.charts.desktop_aria') }}"></canvas>
    </div>
</x-v2.card>
