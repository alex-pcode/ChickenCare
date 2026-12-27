{{-- For people who already keep chickens: what a few more would do to the flock in their records --}}
@php
    $js = __('viability.js');
    $growth = __('ui_v2.growth');
    $words = [
        ...array_replace_recursive(Arr::except(__('ui_v2.viability'), ['question', 'hint', 'when', 'expect']), $growth['words']),
        'growth' => Arr::except($growth, ['words', 'title', 'question', 'hint', 'hint_typical', 'unknown', 'before', 'room', 'bird_price', 'laying_yours', 'feed_yours']),
    ];
    $when = __('ui_v2.viability.when');
    $knowsFlock = $flock['birds'] > 0;
    $hint = [
        'birds' => $growth[$knowsFlock ? 'hint' : 'hint_typical']['birds'],
        'laying' => $growth[$flock['eggsPerHen'] !== null ? 'hint' : 'hint_typical']['laying'],
        'feed' => $growth[$flock['feedPerBird'] !== null ? 'hint' : 'hint_typical']['feed'],
    ];
@endphp

<div class="vv2" x-data="viabilityGrowth({{ Js::from($flock) }}, {{ Js::from(['js' => Arr::only($js, ['locale', 'payback', 'feedOptions', 'productionOptions'])]) }}, {{ Js::from($words) }})">
    <section class="v2-panel vv2-stage" id="vv2-stage" x-ref="stage" aria-label="{{ $growth['title'] }}"
        x-bind:class="{ 'is-result': step === 'result', 'is-loss': results.monthlyProfit < 0 }">
        <div class="vv2-stage__top">
            <x-v2.viability.question step="birds" :title="$growth['question']['birds']" :hint="$hint['birds']" fact="birdsText">
                <div class="vv2-stepper">
                    <button type="button" aria-label="{{ $words['fewer'] }}" x-on:click="changeBirds(-1)" x-bind:disabled="! (birdCount > 1)">−</button>
                    <input type="number" id="bird-count" min="1" max="100" step="1" inputmode="numeric" aria-labelledby="vv2-ask-birds"
                        x-model.number="birdCount" x-on:keydown.enter.prevent="next()">
                    <button type="button" aria-label="{{ $words['more'] }}" x-on:click="changeBirds(1)" x-bind:disabled="birdCount >= 100">+</button>
                </div>
            </x-v2.viability.question>

            <x-v2.viability.question step="start" :title="$growth['question']['start']" :hint="$growth['hint']['start']" fact="startText">
                <div class="vv2-picks" role="radiogroup" aria-labelledby="vv2-ask-start">
                    @foreach (['chick' => 'stat-chicks', 'juvenile' => 'stat-not-laying', 'adult' => 'stat-hens'] as $age => $image)
                        <x-v2.viability.option name="vv2-start" :value="$age" x-bind:checked="selectedStartId === '{{ $age }}'"
                            x-on:change="selectStart('{{ $age }}')" :image="'images/v2/'.$image.'.webp'"
                            :title="$growth['start'][$age]['title']" :when="$growth['start'][$age]['when']"
                            :figure="'startPrice(\''.$age.'\')'" :note="'startNote(\''.$age.'\')'" :suggested="$age === 'adult'" />
                    @endforeach
                </div>
                <div class="vv2-other">
                    <label for="vv2-bird-price">{{ $growth['bird_price'] }}</label>
                    <span class="vv2-money"><span aria-hidden="true">$</span><input type="number" id="vv2-bird-price" min="0" step="0.01" inputmode="decimal"
                        x-model.number="birdPrice" x-on:keydown.enter.prevent="next()"></span>
                </div>
            </x-v2.viability.question>

            <x-v2.viability.question step="room" :title="$growth['question']['room']" :hint="$growth['hint']['room']" fact="spaceText">
                <div class="vv2-picks" role="radiogroup" aria-labelledby="vv2-ask-room">
                    @foreach ($growth['room'] as $id => $option)
                        <x-v2.viability.option name="vv2-room" :value="$id" x-bind:checked="selectedRoomId === '{{ $id }}'"
                            x-on:change="selectRoom('{{ $id }}')" :title="$option['title']" :when="$option['when']" :figure="'money('.$option['cost'].')'" />
                    @endforeach
                </div>
                <div class="vv2-other">
                    <label for="vv2-room-cost">{{ $words['other_amount'] }}</label>
                    <span class="vv2-money"><span aria-hidden="true">$</span><input type="number" id="vv2-room-cost" min="0" inputmode="decimal"
                        x-model.number="roomCost" x-on:keydown.enter.prevent="next()" x-on:input="selectedRoomId = 'other'"></span>
                </div>
            </x-v2.viability.question>

            {{-- Filled in from the records, so only asked when someone wants to change them --}}
            <x-v2.viability.question step="laying" :title="$growth['question']['laying']" :hint="$hint['laying']">
                <div class="vv2-picks" role="radiogroup" aria-labelledby="vv2-ask-laying">
                    @if ($flock['eggsPerHen'] !== null)
                        <x-v2.viability.option name="vv2-laying" value="yours" x-model="selectedLayingId" :title="$growth['like_yours']"
                            :when="$growth['laying_yours']" :figure="'eggsAWeek('.$flock['eggsPerHen'].')'" suggested />
                    @endif
                    @foreach ($js['productionOptions'] as $option)
                        <x-v2.viability.option name="vv2-laying" :value="$option['id']" x-model="selectedLayingId"
                            :title="$words['short']['laying'][$option['id']]" :when="$when['laying'][$option['id']]"
                            :figure="'eggsAWeek('.$option['eggsPerBirdPerWeek'].')'" />
                    @endforeach
                </div>
            </x-v2.viability.question>

            <x-v2.viability.question step="feed" :title="$growth['question']['feed']" :hint="$hint['feed']">
                <div class="vv2-picks" role="radiogroup" aria-labelledby="vv2-ask-feed">
                    @if ($flock['feedPerBird'] !== null)
                        <x-v2.viability.option name="vv2-feed" value="yours" x-model="selectedFeedId" :title="$growth['like_yours']"
                            :when="$growth['feed_yours']" :figure="'aMonth('.$flock['feedPerBird'].' * birdCount)'" suggested />
                    @endif
                    @foreach ($js['feedOptions'] as $option)
                        <x-v2.viability.option name="vv2-feed" :value="$option['id']" x-model="selectedFeedId"
                            :title="$words['short']['feed'][$option['id']]" :when="$when['feed'][$option['id']]"
                            :figure="'aMonth('.$option['costPerBird'].' * birdCount)'" />
                    @endforeach
                </div>
            </x-v2.viability.question>

            <x-v2.viability.question step="price" :hint="$growth['hint']['price']" fact="dozenText">
                @include('viability.partials.price')
            </x-v2.viability.question>

            @include('viability.partials.stage-nav')
        </div>

        @include('viability.partials.landscape')
    </section>

    <div class="vv2-after">
        @if ($knowsFlock)
            <section class="v2-card vv2-flock" aria-labelledby="vv2-flock-title">
                <h2 class="v2-title" id="vv2-flock-title" x-text="tilesTitle">{{ $growth['flock_now'] }}</h2>
                <dl>
                    <template x-for="tile in tiles" x-bind:key="tile.id">
                        <div>
                            <img alt="" width="48" height="48" x-bind:src="@js(asset('images/v2')) + `/${tile.image}.webp`">
                            <dt x-text="tile.label"></dt>
                            <dd class="vv2-flock__value" x-text="tile.value"></dd>
                            <dd x-text="tile.note"></dd>
                        </div>
                    </template>
                </dl>
            </section>
        @else
            <section class="v2-card vv2-unknown" aria-labelledby="vv2-unknown-title">
                <img src="{{ asset('images/v2/hen-notes-sm.webp') }}" alt="" loading="lazy">
                <div>
                    <h2 class="v2-title" id="vv2-unknown-title">{{ $growth['unknown']['title'] }}</h2>
                    <p>{{ $growth['unknown']['text'] }}</p>
                    <p class="vv2-unknown__links">
                        <x-v2.button variant="violet" size="small" :href="route('app.batches.index')">{{ $growth['unknown']['action'] }}</x-v2.button>
                        <a href="{{ route('costs') }}">{{ $growth['unknown']['starter'] }}</a>
                    </p>
                </div>
            </section>
        @endif

        <div class="vv2-after__result" x-show="step === 'result'" x-cloak>
            @include('viability.partials.answers')

            <details class="vv2-numbers" open>
                <summary>{{ $words['numbers'] }}</summary>
                <div class="vv2-numbers__cards">
                    @foreach (['pay' => ['ready', 'feed'], 'get' => ['extra', 'cover', 'first']] as $group => $facts)
                        <x-v2.card :title="$growth['expect'][$group]">
                            <dl class="vv2-facts">
                                @foreach ($facts as $fact)
                                    <div>
                                        <dt>{{ $growth['expect'][$fact] }}</dt>
                                        <dd class="vv2-facts__value" x-text="expect.{{ $fact }}.value"></dd>
                                        <dd x-text="expect.{{ $fact }}.text"></dd>
                                    </div>
                                @endforeach
                            </dl>
                        </x-v2.card>
                    @endforeach

                    <x-v2.card :title="$growth['expect']['what_if']" :subtitle="$growth['expect']['what_if_text']" class="vv2-wide">
                        @include('viability.partials.scenarios', ['current' => 'scenario.id === 0', 'payback' => $growth['expect']['payback']])
                    </x-v2.card>

                    <x-v2.card :title="$growth['before']['title']" class="vv2-wide">
                        <ul class="vv2-missing">
                            <li><strong>{{ $growth['before']['space'] }}</strong> <span x-text="spaceText"></span></li>
                            <li><strong>{{ $growth['before']['settling'] }}</strong> {{ $growth['before']['settling_text'] }}</li>
                            <li x-show="selectedStartId === 'chick'"><strong>{{ $growth['before']['losses'] }}</strong> <span x-text="lossesText"></span></li>
                            <li x-show="selectedStartId !== 'chick'"><strong>{{ $growth['before']['age'] }}</strong> {{ $growth['before']['age_text'] }}</li>
                        </ul>
                    </x-v2.card>
                </div>
            </details>
        </div>
    </div>
</div>
