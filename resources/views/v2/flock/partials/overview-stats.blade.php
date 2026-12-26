{{-- The active batches' figures, as cells of the panel's dark band --}}
@php($kinds = array_filter([
    'laying' => 'laying',
    'not_laying' => 'notLaying',
    'brooding' => $overviewStats['showBrooding'] ? 'brooding' : null,
    'roosters' => 'roosters',
    'chicks' => 'chicks',
]))
@php($icons = ['laying' => '🐔', 'not_laying' => '⏳', 'brooding' => '🪺', 'roosters' => '🐓', 'chicks' => '🐥'])

@foreach ($kinds as $card => $key)
    <x-v2.panel.fact :label="__('flock.overview.cards.'.$card)" :note="$overviewStats[$key]['label']">
        <span class="fv2-stats__icon" aria-hidden="true">{{ $icons[$card] }}</span> {{ $overviewStats[$key]['total'] }}
    </x-v2.panel.fact>
@endforeach
