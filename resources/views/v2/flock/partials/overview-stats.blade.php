{{-- The active batches' figures, as cells of the panel's dark band --}}
@php($kinds = array_filter([
    'laying' => 'laying',
    'not_laying' => 'notLaying',
    'brooding' => $overviewStats['showBrooding'] ? 'brooding' : null,
    'roosters' => 'roosters',
    'chicks' => 'chicks',
]))

@foreach ($kinds as $card => $key)
    <x-v2.panel.fact :label="__('flock.overview.cards.'.$card)" :value="$overviewStats[$key]['total']" :note="$overviewStats[$key]['label']"
        :image="'images/v2/stat-'.str_replace('_', '-', $card).'.webp'" />
@endforeach
