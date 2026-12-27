@php($cards = ['gone' => 'daysGone', 'given' => 'freeEggs', 'eaten' => 'omelettes', 'saw' => 'comedyHours', 'saved' => 'chickensSaved', 'raised' => 'flocksRaised'])

<x-v2.figures @class(['sv2-lifetime', 'sv2-lifetime--strip' => $user->isBusiness()]) heading-id="savings-lifetime-heading" :title="__('savings.lifetime.title')">
    @foreach ($cards as $card => $key)
        <x-v2.figure :label="__('savings.lifetime.cards.'.$card.'.title')" :image="'images/v2/lifetime-'.$card.'.webp'">
            {{ number_format($lifetime[$key]) }}
            <span class="sv2-meta">{{ __('savings.lifetime.cards.'.$card.'.label') }}</span>
        </x-v2.figure>
    @endforeach
</x-v2.figures>
