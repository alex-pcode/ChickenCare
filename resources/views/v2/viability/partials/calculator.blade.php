@php
    use Illuminate\Support\HtmlString;

    $js = __('viability.js');
    $title = new HtmlString(
        '<span class="d-none-mobile">'.e(__('viability.hero.notice')).'</span>'
        .'<span class="d-only-mobile">'.e(__('viability.hero.notice_short')).'</span>'
    );
@endphp

<div class="vv2" x-data="viabilityCalculator({{ Js::from($newDefaults) }}, {{ Js::from(__('viability')) }})">
    <x-v2.panel :title="$title" image="images/cute-chickens-discussing.webp" :alt="__('viability.hero.image_alt')" motion="rock">
        <p>{{ __('ui_v2.viability.intro') }} <span class="vv2-intro-more">{{ __('ui_v2.viability.intro_more') }}</span></p>
        <x-slot:facts id="vv2-answers">
            <x-v2.panel.fact :label="__('viability.metrics.monthly_profit')">
                <span x-text="showResults ? formatUsd(results.monthlyProfit) : '—'">—</span>
                <span class="vv2-verdict" x-show="showResults" x-cloak x-bind:class="isProfitable ? 'vv2-verdict--good' : 'vv2-verdict--bad'">
                    <span aria-hidden="true" x-text="isProfitable ? '↗' : '↘'"></span>
                    <span x-text="isProfitable ? i18n.labels.profitable : i18n.labels.loss"></span>
                </span>
            </x-v2.panel.fact>
            <x-v2.panel.fact :label="__('viability.sections.annual_summary.first_year_profit')">
                <span x-text="showResults ? formatUsd(results.annualProfit) : '—'">—</span>
            </x-v2.panel.fact>
            <x-v2.panel.fact :label="__('viability.sections.payback.payback_period')">
                <span x-text="showResults ? paybackText : '—'">—</span>
            </x-v2.panel.fact>
        </x-slot:facts>
    </x-v2.panel>

    {{-- Starting investment --}}
    <x-v2.card :title="__('viability.sections.starting_investment.title')">
        <p class="vv2-intro">{{ __('viability.sections.starting_investment.description') }}</p>
        <p class="vv2-note"><strong>{{ __('viability.sections.starting_investment.reminder_title') }}</strong> {{ __('viability.sections.starting_investment.reminder_body') }}</p>

        <fieldset class="vv2-choices vv2-choices--4">
            <legend class="v2-sr">{{ __('viability.sections.starting_investment.title') }}</legend>
            @foreach ($js['startingCostOptions'] as $i => $option)
                <label class="vv2-choice">
                    <input type="radio" name="vv2-cost" class="vv2-choice__radio"
                        x-bind:checked="selectedStartingCostId === @js($option['id'])"
                        x-on:change="selectStartingCost(startingCostOptions[{{ $i }}])">
                    <span class="vv2-choice__figure">${{ $option['cost'] }}</span>
                    <span class="vv2-choice__title">{{ $option['title'] }}</span>
                    <span class="vv2-choice__desc">{{ $option['description'] }}</span>
                    @include('viability.partials.details', ['details' => $option['details']])
                </label>
            @endforeach
        </fieldset>

        <div class="vv2-custom" x-bind:class="{ 'is-selected': selectedStartingCostId === 'custom' }">
            <div>
                <h3 class="vv2-custom__title"><label for="vv2-custom-amount">{{ __('viability.sections.starting_investment.custom_amount_title') }}</label></h3>
                <p class="v2-muted" id="vv2-custom-help">{{ __('viability.sections.starting_investment.custom_amount_description') }}</p>
            </div>
            <div class="vv2-custom__input">
                <input type="number" min="0" id="vv2-custom-amount" class="v2-input" inputmode="decimal" aria-describedby="vv2-custom-help"
                    x-model.number="startingCost"
                    x-on:input="selectedStartingCostId = startingCostOptions.find(o => o.cost === startingCost)?.id || 'custom'">
                <span class="v2-muted">{{ __('viability.sections.starting_investment.currency_label') }}</span>
            </div>
        </div>
    </x-v2.card>

    {{-- Acquisition method --}}
    <x-v2.card :title="__('viability.sections.acquisition.title')">
        <p class="vv2-intro">{{ __('viability.sections.acquisition.description') }}</p>
        <fieldset class="vv2-choices vv2-choices--2">
            <legend class="v2-sr">{{ __('viability.sections.acquisition.title') }}</legend>
            @foreach ($js['acquisitionOptions'] as $option)
                <label class="vv2-choice">
                    <input type="radio" name="vv2-acquisition" class="vv2-choice__radio" value="{{ $option['id'] }}" x-model="selectedAcquisitionId">
                    <span class="vv2-choice__figure" aria-hidden="true">{{ $option['emoji'] }}</span>
                    <span class="vv2-choice__title">{{ $option['title'] }}</span>
                    <span class="vv2-choice__desc">{{ $option['description'] }}</span>
                    @if ($option['layingDelayMonths'] > 0)
                        <x-v2.badge tone="warn" class="vv2-choice__badge">{{ str_replace(':months', $option['layingDelayMonths'], $js['labels']['months_until_laying']) }}</x-v2.badge>
                    @endif
                    @include('viability.partials.details', ['details' => $option['details']])
                </label>
            @endforeach
        </fieldset>
    </x-v2.card>

    {{-- Setup parameters --}}
    <x-v2.card :title="__('viability.sections.parameters.title')">
        <x-v2.form-row>
            <x-v2.input type="number" id="bird-count" :label="__('viability.sections.parameters.bird_count')" min="1" max="100" step="1" inputmode="numeric" x-model.number="birdCount" />
            <x-v2.input type="number" id="egg-price" :label="__('viability.sections.parameters.egg_price')" min="0" step="0.01" inputmode="decimal" x-model.number="eggPrice" />
        </x-v2.form-row>
    </x-v2.card>

    {{-- Feeding approach --}}
    <x-v2.card :title="__('viability.sections.feeding.title')">
        <p class="vv2-intro">{{ __('viability.sections.feeding.description') }}</p>
        <fieldset class="vv2-choices vv2-choices--3">
            <legend class="v2-sr">{{ __('viability.sections.feeding.title') }}</legend>
            @foreach ($js['feedOptions'] as $option)
                <label class="vv2-choice">
                    <input type="radio" name="vv2-feed" class="vv2-choice__radio" value="{{ $option['id'] }}" x-model="selectedFeedId">
                    <span class="vv2-choice__figure">${{ number_format($option['costPerBird'], 2) }}</span>
                    <span class="vv2-choice__title">{{ $option['title'] }}</span>
                    <span class="vv2-choice__desc">{{ $option['description'] }}</span>
                    @include('viability.partials.details', ['details' => $option['details']])
                </label>
            @endforeach
        </fieldset>
    </x-v2.card>

    {{-- Egg production scenario --}}
    <x-v2.card :title="__('viability.sections.production.title')">
        <p class="vv2-intro">{{ __('viability.sections.production.description') }}</p>
        <fieldset class="vv2-choices vv2-choices--3">
            <legend class="v2-sr">{{ __('viability.sections.production.title') }}</legend>
            @foreach ($js['productionOptions'] as $option)
                <label class="vv2-choice">
                    <input type="radio" name="vv2-production" class="vv2-choice__radio" value="{{ $option['id'] }}" x-model="selectedProductionId">
                    <span class="vv2-choice__figure">{{ $option['eggsPerBirdPerWeek'] }}</span>
                    <span class="vv2-choice__title">{{ $option['title'] }}</span>
                    <span class="vv2-choice__desc">{{ $option['description'] }}</span>
                    @include('viability.partials.details', ['details' => $option['details']])
                </label>
            @endforeach
        </fieldset>
    </x-v2.card>

    <div id="vv2-results" class="vv2-results">
        <x-v2.card x-show="!showResults" x-cloak>
            <x-v2.empty :title="__('ui_v2.viability.no_birds')" />
        </x-v2.card>

        <x-v2.figures :title="__('viability.sections.analysis.title')" x-show="showResults" class="vv2-analysis">
            <x-v2.figure :label="__('viability.metrics.monthly_egg_production')">
                <span x-text="results.monthlyEggProduction"></span>
                <span class="vv2-meta" x-text="results.layingDelayMonths > 0 ? interpolate(i18n.labels.after_months, { months: results.layingDelayMonths }) : i18n.labels.eggs_per_month"></span>
            </x-v2.figure>
            <x-v2.figure :label="__('viability.metrics.monthly_egg_value')">
                <span x-text="formatUsd(results.monthlyEggValue)"></span>
                <span class="vv2-meta" x-text="i18n.labels.potential_revenue"></span>
            </x-v2.figure>
            <x-v2.figure :label="__('viability.metrics.monthly_feed_cost')">
                <span x-text="formatUsd(results.monthlyFeedCost)"></span>
                <span class="vv2-meta" x-text="i18n.labels.total_feed_expense"></span>
            </x-v2.figure>
            <x-v2.figure :label="__('viability.metrics.monthly_profit')">
                <span x-text="formatUsd(results.monthlyProfit)"></span>
                <span class="vv2-meta">
                    <span class="v2-badge" x-bind:class="isProfitable ? 'v2-badge--up' : 'v2-badge--down'">
                        <span aria-hidden="true" x-text="isProfitable ? '↗' : '↘'"></span>
                        <span x-text="isProfitable ? i18n.labels.profitable : i18n.labels.loss"></span>
                    </span>
                </span>
            </x-v2.figure>
        </x-v2.figures>

        <x-v2.card :title="__('viability.sections.timeline.title')" x-show="showResults && results.layingDelayMonths > 0" x-cloak class="vv2-timeline">
            <ul>
                <li x-text="interpolate(@js(__('viability.sections.timeline.non_laying_period')), { months: results.layingDelayMonths, cost: formatUsd(results.nonLayingFeedCost) })"></li>
                <li x-text="interpolate(@js(__('viability.sections.timeline.first_year_production')), { months: 12 - results.layingDelayMonths })"></li>
                <li>{{ __('viability.sections.timeline.starting_investment') }}</li>
            </ul>
        </x-v2.card>

        <div class="vv2-pair" x-show="showResults">
            <x-v2.card :title="__('viability.sections.annual_summary.title')">
                <dl class="vv2-rows">
                    <div>
                        <dt>{{ __('viability.sections.annual_summary.first_year_feed_cost') }}</dt>
                        <dd><span x-text="formatUsd(results.annualFeedCost)"></span><small x-text="interpolate(i18n.labels.times_twelve, { amount: formatUsd(results.monthlyFeedCost) })"></small></dd>
                    </div>
                    <div>
                        <dt>{{ __('viability.sections.annual_summary.first_year_egg_value') }}</dt>
                        <dd><span x-text="formatUsd(results.annualEggValue)"></span><small x-text="interpolate(i18n.labels.times_laying_months, { amount: formatUsd(results.monthlyEggValue), months: 12 - results.layingDelayMonths })"></small></dd>
                    </div>
                </dl>
                <p class="vv2-warning" x-show="results.layingDelayMonths > 0" x-cloak x-text="interpolate(@js(__('viability.sections.annual_summary.non_laying_months')), { months: results.layingDelayMonths })"></p>
                <dl class="vv2-rows vv2-rows--total">
                    <div>
                        <dt>{{ __('viability.sections.annual_summary.first_year_profit') }}</dt>
                        <dd x-bind:class="results.annualProfit >= 0 ? 'vv2-good' : 'vv2-bad'">
                            <span aria-hidden="true" x-text="results.annualProfit >= 0 ? '↗' : '↘'"></span>
                            <span x-text="formatUsd(results.annualProfit)"></span>
                        </dd>
                    </div>
                </dl>
            </x-v2.card>

            <x-v2.card :title="__('viability.sections.payback.title')">
                <dl class="vv2-rows">
                    <div>
                        <dt>{{ __('viability.sections.payback.starting_investment') }}</dt>
                        <dd x-text="formatUsd(startingCost)"></dd>
                    </div>
                    <div>
                        <dt>{{ __('viability.sections.payback.monthly_profit') }}</dt>
                        <dd x-bind:class="results.monthlyProfit >= 0 ? 'vv2-good' : 'vv2-bad'">
                            <span aria-hidden="true" x-text="results.monthlyProfit >= 0 ? '↗' : '↘'"></span>
                            <span x-text="formatUsd(results.monthlyProfit)"></span>
                        </dd>
                    </div>
                </dl>
                <dl class="vv2-rows vv2-rows--total">
                    <div>
                        <dt>{{ __('viability.sections.payback.payback_period') }}</dt>
                        <dd><span class="v2-badge vv2-payback" x-bind:class="{ green: 'v2-badge--up', orange: 'v2-badge--warn', red: 'v2-badge--down' }[paybackColor]" x-text="paybackText"></span></dd>
                    </div>
                </dl>
            </x-v2.card>
        </div>

        <x-v2.card :title="__('viability.sections.assessment.title')" x-show="showResults" class="vv2-assessment">
            <div class="vv2-assessment__main">
                <h3>{{ __('viability.sections.assessment.your_assessment') }}</h3>
                <p x-text="assessmentText"></p>
            </div>
            <div>
                <h3>{{ __('viability.sections.assessment.recommendations') }}</h3>
                <p x-text="recommendationText"></p>
            </div>
            <div>
                <h3>{{ __('viability.sections.assessment.break_even_title') }}</h3>
                <p>{{ __('viability.sections.assessment.break_even_body') }}</p>
            </div>
        </x-v2.card>
    </div>

    {{-- Keeps the answer in sight while the choices change. On the body, because the calculator's container would hold a fixed element --}}
    <template x-teleport="body">
    <div class="ui-v2 ui-v2-portal">
    <div class="vv2-bar" x-cloak
        x-data="{ heroInView: true, resultsInView: false }"
        x-init="
            const watch = (element, key) => new IntersectionObserver(([entry]) => { $data[key] = entry.isIntersecting }).observe(element);
            watch(document.getElementById('vv2-answers'), 'heroInView');
            watch(document.getElementById('vv2-results'), 'resultsInView');
        "
        x-show="showResults && !heroInView && !resultsInView">
        <p>
            <span>{{ __('viability.metrics.monthly_profit') }}</span>
            <strong>
                <span aria-hidden="true" x-text="isProfitable ? '↗' : '↘'"></span>
                <span x-text="formatUsd(results.monthlyProfit)"></span>
                <span class="v2-sr" x-text="isProfitable ? i18n.labels.profitable : i18n.labels.loss"></span>
            </strong>
        </p>
        <p><span>{{ __('viability.sections.payback.payback_period') }}</span><strong x-text="paybackText"></strong></p>
        <x-v2.button variant="violet" size="small" x-on:click="document.getElementById('vv2-results').scrollIntoView({ behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' })"><span class="vv2-bar__label">{{ __('viability.sections.analysis.title') }}</span> <span aria-hidden="true">↓</span></x-v2.button>
    </div>
    </div>
    </template>
</div>
