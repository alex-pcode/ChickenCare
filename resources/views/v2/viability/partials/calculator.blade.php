@php
    $js = __('viability.js');
    $words = __('ui_v2.viability');
@endphp

<div class="vv2" x-data="viabilityV2({{ Js::from($newDefaults) }}, {{ Js::from(__('viability')) }}, {{ Js::from($words) }})">
    {{-- One question at a time while the hen walks along; then the ground opens up into the answer --}}
    <section class="v2-panel vv2-stage" id="vv2-stage" x-ref="stage" aria-label="{{ __('viability.page.title') }}"
        x-bind:class="{ 'is-result': step === 'result', 'is-loss': results.monthlyProfit < 0 }">
        <div class="vv2-stage__top">
            <x-v2.viability.question step="birds" :hint="$words['hint']['birds']" fact="eggsText">
                <div class="vv2-stepper">
                    <button type="button" aria-label="{{ $words['fewer'] }}" x-on:click="changeBirds(-1)" x-bind:disabled="! (birdCount > 1)">−</button>
                    <input type="number" id="bird-count" min="1" max="100" step="1" inputmode="numeric" aria-labelledby="vv2-ask-birds"
                        x-model.number="birdCount" x-on:keydown.enter.prevent="next()">
                    <button type="button" aria-label="{{ $words['more'] }}" x-on:click="changeBirds(1)" x-bind:disabled="birdCount >= 100">+</button>
                </div>
            </x-v2.viability.question>

            <x-v2.viability.question step="start" :hint="$words['hint']['start']">
                <div class="vv2-picks" role="radiogroup" aria-labelledby="vv2-ask-start">
                    @foreach ($js['acquisitionOptions'] as $option)
                        <x-v2.viability.option name="vv2-acquisition" :value="$option['id']" x-model="selectedAcquisitionId"
                            :title="$words['short'][$option['id']]" :when="$words['when']['start'][$option['id']]"
                            :image="'images/v2/'.($option['id'] === 'baby_chicks' ? 'stat-chicks' : 'stat-hens').'.webp'"
                            :figure="'birdPriceText(\''.$option['id'].'\')'" :suggested="$option['id'] === 'laying_hens'" />
                    @endforeach
                </div>
            </x-v2.viability.question>

            <x-v2.viability.question step="cost" :hint="$words['hint']['cost']" fact="birdCostText">
                <div class="vv2-picks" role="radiogroup" aria-labelledby="vv2-ask-cost">
                    @foreach ($js['startingCostOptions'] as $i => $option)
                        <x-v2.viability.option name="vv2-cost" :value="$option['id']"
                            x-bind:checked="selectedStartingCostId === '{{ $option['id'] }}'"
                            x-on:change="selectStartingCost(startingCostOptions[{{ $i }}])"
                            :title="$words['short']['cost'][$option['id']]" :when="$words['when']['cost'][$option['id']]"
                            :figure="'money('.$option['cost'].')'" :suggested="$option['id'] === 'basic'" />
                    @endforeach
                </div>
                <div class="vv2-other">
                    <label for="vv2-custom-amount">{{ $words['other_amount'] }}</label>
                    <span class="vv2-money"><span aria-hidden="true">$</span><input type="number" id="vv2-custom-amount" min="0" inputmode="decimal"
                        x-model.number="startingCost" x-on:keydown.enter.prevent="next()"
                        x-on:input="selectedStartingCostId = startingCostOptions.find((option) => option.cost === startingCost)?.id || 'custom'"></span>
                </div>
            </x-v2.viability.question>

            <x-v2.viability.question step="feed" :hint="$words['hint']['feed']">
                <div class="vv2-picks" role="radiogroup" aria-labelledby="vv2-ask-feed">
                    @foreach ($js['feedOptions'] as $option)
                        <x-v2.viability.option name="vv2-feed" :value="$option['id']" x-model="selectedFeedId"
                            :title="$words['short']['feed'][$option['id']]" :when="$words['when']['feed'][$option['id']]"
                            :figure="'aMonth('.$option['costPerBird'].' * birdCount)'" :suggested="$option['id'] === 'standard'" />
                    @endforeach
                </div>
            </x-v2.viability.question>

            <x-v2.viability.question step="laying" :hint="$words['hint']['laying']">
                <div class="vv2-picks" role="radiogroup" aria-labelledby="vv2-ask-laying">
                    @foreach ($js['productionOptions'] as $option)
                        <x-v2.viability.option name="vv2-laying" :value="$option['id']" x-model="selectedProductionId"
                            :title="$words['short']['laying'][$option['id']]" :when="$words['when']['laying'][$option['id']]"
                            :figure="'eggsAWeek('.$option['eggsPerBirdPerWeek'].')'" :suggested="$option['id'] === 'realistic'" />
                    @endforeach
                </div>
            </x-v2.viability.question>

            <x-v2.viability.question step="price" :hint="$words['hint']['price']" fact="dozenText">
                @include('viability.partials.price')
            </x-v2.viability.question>

            @include('viability.partials.stage-nav')
        </div>

        @include('viability.partials.landscape')
    </section>

    <div class="vv2-after" x-show="step === 'result'" x-cloak>
        @include('viability.partials.answers')

        <details class="vv2-numbers" open>
            <summary>{{ $words['numbers'] }}</summary>
            <div class="vv2-numbers__cards">
                @foreach ([
                    'pay' => ['once' => 'money(target.start)', 'monthly' => 'money(results.monthlyFeedCost)', 'budget' => 'money(results.totalFirstYearCost)'],
                    'get' => ['eggs' => 'eggsAWeek(selectedProduction.eggsPerBirdPerWeek)', 'first' => 'firstEggsValue', 'worth' => 'aMonth(results.monthlyEggValue)'],
                ] as $group => $facts)
                    <x-v2.card :title="$words['expect'][$group]">
                        <dl class="vv2-facts">
                            @foreach ($facts as $fact => $value)
                                <div>
                                    <dt>{{ $words['expect'][$fact] }}</dt>
                                    <dd class="vv2-facts__value" x-text="{{ $value }}"></dd>
                                    <dd x-text="expect.{{ $fact }}"></dd>
                                </div>
                            @endforeach
                        </dl>
                    </x-v2.card>
                @endforeach

                <x-v2.card :title="$words['one_egg']" class="vv2-egg-card">
                    <div class="vv2-egg" aria-hidden="true"><i x-bind:class="{ 'is-full': feedShare === 100 }" x-bind:style="`height:${feedShare}%`"></i></div>
                    <dl class="vv2-rows">
                        <div>
                            <dt>{{ $words['sells_for'] }}</dt>
                            <dd x-text="exact(eggPrice || 0)"></dd>
                        </div>
                        <div>
                            <dt><i class="vv2-swatch vv2-swatch--feed" aria-hidden="true"></i>{{ $words['feed_share'] }}</dt>
                            <dd x-text="exact(-feedPerEgg)"></dd>
                        </div>
                        <div class="vv2-rows__total">
                            <dt><i class="vv2-swatch vv2-swatch--yours" aria-hidden="true"></i>{{ $words['your_share'] }}</dt>
                            <dd x-bind:class="{ 'vv2-bad': ! isProfitable }" x-text="exact((eggPrice || 0) - feedPerEgg)"></dd>
                        </div>
                    </dl>
                    <p class="vv2-explain" x-text="expect.egg"></p>
                </x-v2.card>

                <x-v2.card :title="$words['first_year']" class="vv2-year">
                    <dl class="vv2-rows">
                        <div>
                            <dt>{{ $words['eggs_laid'] }}</dt>
                            <dd x-text="number(results.monthlyEggProduction * results.layingMonths)"></dd>
                        </div>
                        <div>
                            <dt>{{ $words['eggs_worth'] }}</dt>
                            <dd x-text="exact(results.annualEggValue)"></dd>
                        </div>
                        <div>
                            <dt>{{ $words['feed_share'] }}</dt>
                            <dd x-text="exact(-results.annualFeedCost)"></dd>
                        </div>
                        <div>
                            <dt>{{ $words['ask']['cost'] }}</dt>
                            <dd x-text="exact(-target.start)"></dd>
                        </div>
                        <div class="vv2-rows__total">
                            <dt>{{ $words['after_year'] }}</dt>
                            <dd x-bind:class="results.annualProfit - target.start < 0 ? 'vv2-bad' : 'vv2-good'" x-text="exact(results.annualProfit - target.start)"></dd>
                        </div>
                        <div>
                            <dt>{{ $words['expect']['next_years'] }}</dt>
                            <dd x-text="exact(results.monthlyProfit * 12)"></dd>
                        </div>
                    </dl>
                    <p class="vv2-explain" x-text="expect.year"></p>
                </x-v2.card>

                <x-v2.card :title="$words['expect']['what_if']" :subtitle="$words['expect']['what_if_text']" class="vv2-wide">
                    @include('viability.partials.scenarios', ['current' => 'scenario.id === selectedProductionId', 'payback' => $words['expect']['payback']])
                </x-v2.card>

                <x-v2.card :title="$words['expect']['not_counted']" class="vv2-wide">
                    <h3 class="vv2-missing__title">{{ $words['expect']['good_part'] }}</h3>
                    <ul class="vv2-missing vv2-missing--good">
                        @foreach (['saved', 'raised', 'saw'] as $joy)
                            <li>
                                <img src="{{ asset("images/v2/lifetime-{$joy}.webp") }}" alt="" width="96" height="96" loading="lazy">
                                <div><strong x-text="joys.{{ $joy }}.title"></strong> <span x-text="joys.{{ $joy }}.text"></span></div>
                            </li>
                        @endforeach
                    </ul>
                    <h3 class="vv2-missing__title">{{ $words['expect']['keep_in_mind'] }}</h3>
                    <ul class="vv2-missing">
                        @foreach ($words['expect']['not_counted_items'] as $title => $text)
                            <li><strong>{{ $title }}</strong> {{ $text }}</li>
                        @endforeach
                    </ul>
                </x-v2.card>
            </div>
        </details>
    </div>

    @isset($after)
        @include($after)
    @endisset
</div>
