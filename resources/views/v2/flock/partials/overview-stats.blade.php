@php($kinds = array_filter([
    'laying' => 'laying',
    'not_laying' => 'notLaying',
    'brooding' => $overviewStats['showBrooding'] ? 'brooding' : null,
    'roosters' => 'roosters',
    'chicks' => 'chicks',
]))
@php($icons = ['laying' => '🐔', 'not_laying' => '⏳', 'brooding' => '🪺', 'roosters' => '🐓', 'chicks' => '🐥'])

<dl class="fv2-stats">
    @foreach ($kinds as $card => $key)
        <div>
            <dt><span class="fv2-stats__icon" aria-hidden="true">{{ $icons[$card] }}</span>{{ __('flock.overview.cards.'.$card) }}</dt>
            <dd>{{ $overviewStats[$key]['total'] }}<small>{{ $overviewStats[$key]['label'] }}</small></dd>
        </div>
    @endforeach
</dl>
