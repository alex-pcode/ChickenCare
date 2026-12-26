@php($justSaved = $justSaved ?? false)
<div class="dv2" id="dashboard-v2" data-refresh-synced>
    @include('dashboard.v2.partials.overview')

    @include('dashboard.v2.partials.logger')

    @if ($setup)
        @include('dashboard.v2.partials.setup')
    @endif

    @if ($lastEntry)
        <div class="dv2-row">
            @include('dashboard.v2.partials.chart')
            @include('dashboard.v2.partials.compare')
        </div>
    @endif

    @if ($money === null)
        @include('dashboard.v2.partials.premium')
    @elseif ($lastEntry || $money['hasHistory'] || $farmLog->isNotEmpty())
        <div class="dv2-row">
            @include('dashboard.v2.partials.money')
            @include('dashboard.v2.partials.farm-log')
        </div>
    @endif
</div>
