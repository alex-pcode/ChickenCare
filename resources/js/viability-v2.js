import { assemble, clamp, createStage } from './viability-stage.js';

// The v2 calculator on /costs. All cost maths is delegated to viabilityCalculator, so the page
// can never disagree with v1 or the homepage. The questions and the landscape come from
// viability-stage.js. For people who already keep chickens there is viability-growth.js.

// How well hens lay is hard to know up front: it starts at the average and can be changed
// from the result, like every other answer.
const STEPS = ['birds', 'start', 'cost', 'feed', 'price'];

// What one bird costs to buy, as in the texts of lang/*/viability.php
const BIRD_PRICE = { baby_chicks: [3, 5], laying_hens: [15, 25] };

window.viabilityV2 = function viabilityV2(defaults, translations, words) {
    const engine = window.viabilityCalculator(defaults, translations);
    const engineInit = engine.init;
    const { stage, count, number } = createStage(STEPS, translations, words);

    const additions = {
        init() {
            engineInit.call(this);

            // The cheapest setup counts on birds you're given. Start from one that buys them.
            const basic = this.startingCostOptions.find((option) => option.id === 'basic');

            if (basic) {
                this.selectStartingCost(basic);
            }

            this.settle();
        },

        get answers() {
            const { short, ask } = words;

            return [
                { step: 'birds', image: 'nav-flock', value: number.format(this.birdCount) },
                { step: 'start', image: this.selectedAcquisitionId === 'baby_chicks' ? 'stat-chicks' : 'stat-hens', value: short[this.selectedAcquisitionId] },
                { step: 'cost', image: 'nav-dashboard', value: this.money(this.target.start) },
                { step: 'feed', image: 'nav-feed', value: short.feed[this.selectedFeedId] },
                { step: 'laying', image: 'nav-eggs', value: short.laying[this.selectedProductionId] },
                { step: 'price', image: 'nav-expenses', value: this.exact(this.eggPrice || 0) },
            ].map((answer) => ({ ...answer, label: ask[answer.step] }));
        },

        get birdsLabel() {
            return count(this.selectedAcquisitionId === 'baby_chicks' ? words.chicks : words.hens, this.birdCount);
        },

        // ---------- Guidance, worked out for this flock ----------

        eggsAWeek(perBird) {
            return words.eggs_a_week.replace(':count', number.format(Math.round(perBird * (this.birdCount || 0))));
        },

        // Whole eggs, except for a few hens, where rounding would hide too much
        eggsADay(weekly) {
            return number.format(weekly >= 14 ? Math.round(weekly / 7) : weekly / 7);
        },

        priceRange(low, high) {
            return `${this.money(low)}–${this.money(high)}`;
        },

        birdPriceText(id) {
            return words.each.replace(':price', this.priceRange(...BIRD_PRICE[id]));
        },

        get eggsText() {
            if (!this.showResults) {
                return '';
            }

            const perBird = this.selectedProduction.eggsPerBirdPerWeek;

            return words.about_eggs.replace(':eggs', this.eggsAWeek(perBird)).replace(':day', this.eggsADay(perBird * this.birdCount));
        },

        get birdCostText() {
            const [low, high] = BIRD_PRICE[this.selectedAcquisitionId];

            return words.bird_cost.replace(':birds', this.birdsLabel).replace(':price', this.priceRange(low * this.birdCount, high * this.birdCount));
        },

        get dozenText() {
            return words.a_dozen.replace(':price', this.exact((this.eggPrice || 0) * 12));
        },

        // ---------- What to expect: a sentence for every number ----------

        get firstEggsValue() {
            const { layingDelayMonths } = this.results;

            return layingDelayMonths > 0 ? words.expect.first_later.replace(':time', this.duration(layingDelayMonths)) : words.expect.first_now;
        },

        get expect() {
            const text = words.expect;
            const r = this.results;
            const weekly = this.selectedProduction.eggsPerBirdPerWeek * (this.birdCount || 0);
            const price = this.exact(this.eggPrice || 0);
            const margin = (this.eggPrice || 0) - this.feedPerEgg;
            const afterYear = r.annualProfit - this.target.start;
            let year = text.year_ahead;

            if (r.monthlyProfit <= 0) {
                year = text.year_loss;
            } else if (afterYear < 0) {
                year = text.year_short;
            }

            return {
                once: text.once_text,
                monthly: text.monthly_text.replace(':birds', this.birdsLabel).replace(':amount', this.exact((r.monthlyFeedCost * 12) / 365)),
                eggs: text.eggs_text.replace(':day', this.eggsADay(weekly)).replace(':dozens', number.format(weekly / 12)),
                budget: text.budget_text,
                first: r.layingDelayMonths > 0
                    ? text.first_later_text.replace(':amount', this.money(r.nonLayingFeedCost))
                    : text.first_now_text,
                worth: text.worth_text.replace(':price', price),
                egg: (margin > 0 ? text.egg_ahead : text.egg_short)
                    .replace(':feed', this.exact(this.feedPerEgg))
                    .replace(':price', price)
                    .replace(':margin', this.exact(Math.abs(margin))),
                year: year.replace(':amount', this.money(Math.abs(afterYear))),
            };
        },

        // What money doesn't show. Counted as on the savings page: half an hour of comedy a day
        get joys() {
            const text = words.expect;

            return {
                saved: { title: count(words.saved_birds, this.birdCount || 0), text: text.saved_text },
                raised: {
                    title: text.raised,
                    text: this.selectedAcquisitionId === 'baby_chicks' ? text.raised_text : text.raised_later_text,
                },
                saw: { title: text.saw.replace(':count', number.format(Math.floor(365 * 0.5))), text: text.saw_text },
            };
        },

        // The same answers with hens that lay badly, normally and well
        get scenarios() {
            return this.productionOptions.map((option) => {
                const then = this.resultsWith({ selectedProduction: option });

                return {
                    id: option.id,
                    title: `${words.short.laying[option.id]}: ${this.eggsAWeek(option.eggsPerBirdPerWeek)}`,
                    when: words.when.laying[option.id],
                    payback: this.paybackLabel(then.paybackPeriod),
                    left: this.exact(then.monthlyProfit),
                };
            });
        },

        // ---------- One egg ----------

        get feedPerEgg() {
            const { monthlyFeedCost, monthlyEggProduction } = this.results;

            return monthlyEggProduction > 0 ? monthlyFeedCost / monthlyEggProduction : 0;
        },

        get feedShare() {
            const price = Math.max(0, this.eggPrice || 0);

            return price > 0 ? clamp(this.feedPerEgg / price, 0, 1) * 100 : 100;
        },

        // ---------- What would help ----------

        resultsWith(change) {
            return this.calculateViability.call({
                birdCount: this.birdCount,
                eggPrice: this.eggPrice,
                startingCost: this.startingCost,
                selectedFeed: this.selectedFeed,
                selectedProduction: this.selectedProduction,
                selectedAcquisition: this.selectedAcquisition,
                ...change,
            });
        },

        get ideas() {
            if (!this.showResults) {
                return [];
            }

            const cheaperFeed = this.feedOptions.filter((o) => o.costPerBird < this.selectedFeed.costPerBird).at(-1);
            const cheaperSetup = this.startingCostOptions.filter((o) => o.cost < this.startingCost).at(-1);
            const hens = this.acquisitionOptions.find((o) => o.layingDelayMonths === 0);
            const nextStep = Math.floor(Math.max(0, this.eggPrice || 0) * 20 + 0.001) + 1;
            // The next 5 cents, or the first price that leaves something after feed
            const eggPrice = Math.max(nextStep, Math.floor(this.feedPerEgg * 20 + 0.001) + 1) / 20;

            return this.rank([
                { id: 'price', label: words.idea_price.replace(':amount', this.exact(eggPrice)), change: { eggPrice }, apply: () => { this.eggPrice = eggPrice; } },
                cheaperFeed && { id: 'feed', label: cheaperFeed.title, change: { selectedFeed: cheaperFeed }, apply: () => { this.selectedFeedId = cheaperFeed.id; } },
                cheaperSetup && { id: 'setup', label: cheaperSetup.title, change: { startingCost: cheaperSetup.cost }, apply: () => { this.selectStartingCost(cheaperSetup); } },
                this.results.layingDelayMonths > 0 && hens && { id: 'hens', label: hens.title, change: { selectedAcquisition: hens }, apply: () => { this.selectedAcquisitionId = hens.id; } },
            ].filter(Boolean));
        },
    };

    return assemble(engine, stage, additions);
};
