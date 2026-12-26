@php($kinds = array_filter([
    'laying' => 'laying',
    'not_laying' => 'notLaying',
    'brooding' => $overviewStats['showBrooding'] ? 'brooding' : null,
    'roosters' => 'roosters',
    'chicks' => 'chicks',
]))

<dl class="fv2-stats">
    @foreach ($kinds as $card => $key)
        <div>
            <dt>{{ __('flock.overview.cards.'.$card) }}</dt>
            <dd>{{ $overviewStats[$key]['total'] }}<small>{{ $overviewStats[$key]['label'] }}</small></dd>
        </div>
    @endforeach
</dl>
