import { assemble, clamp, createStage } from './viability-stage.js';

// The v2 viability page, for people who already keep chickens: would a few more pay off?
// Only the new birds are counted, on top of the flock they have. FlockGrowthService hands
// over what their records say; where it says null, typical numbers step in.

// How the new ones lay, the feed and the egg price come from the records, so they aren't
// asked. They can be changed from the result.
const STEPS = ['birds', 'start', 'room'];

const WEEKS_A_MONTH = 365 / 12 / 7;

// Without a purchase of their own to go by: price per bird, and months until the first egg
const TYPICAL = {
    chick: { price: 4, layingAfter: 5 },
    juvenile: { price: 12, layingAfter: 2 },
    adult: { price: 20, layingAfter: 0 },
};

const ROOM = { enough: 0, some: 100, coop: 400 };

const positive = (value) => Math.max(0, Number(value) || 0);

window.viabilityGrowth = function viabilityGrowth(flock, translations, words) {
    const { stage, count, number } = createStage(STEPS, translations, words);
    const feedOptions = translations.js?.feedOptions ?? [];
    const layingOptions = translations.js?.productionOptions ?? [];
    const text = words.growth;

    const page = {
        flock,
        birdCount: 5,
        selectedStartId: 'adult',
        birdPrice: 0,
        selectedRoomId: 'enough',
        roomCost: 0,
        selectedLayingId: flock.eggsPerHen === null ? 'realistic' : 'yours',
        selectedFeedId: flock.feedPerBird === null ? 'standard' : 'yours',
        eggPrice: flock.eggPrice,

        init() {
            this.birdPrice = this.priceOf(this.selectedStartId);
            this.settle();
        },

        // ---------- Answers ----------

        priceOf(id) {
            return flock.bought[id].price ?? TYPICAL[id].price;
        },

        layingAfter(id) {
            return flock.bought[id].layingAfter ?? TYPICAL[id].layingAfter;
        },

        selectStart(id) {
            this.selectedStartId = id;
            this.birdPrice = this.priceOf(id);
        },

        selectRoom(id) {
            this.selectedRoomId = id;
            this.roomCost = ROOM[id];
        },

        eggsPerHen(id) {
            return id === 'yours' ? flock.eggsPerHen : layingOptions.find((option) => option.id === id).eggsPerBirdPerWeek;
        },

        feedPerBird(id) {
            return id === 'yours' ? flock.feedPerBird : feedOptions.find((option) => option.id === id).costPerBird;
        },

        get showResults() {
            return this.birdCount > 0;
        },

        get startingCost() {
            return positive(this.birdCount) * positive(this.birdPrice) + positive(this.roomCost);
        },

        // ---------- What the new birds bring in ----------

        resultsWith(change = {}) {
            const answers = {
                birds: positive(this.birdCount),
                eggsPerHen: this.eggsPerHen(this.selectedLayingId),
                feedPerBird: this.feedPerBird(this.selectedFeedId),
                eggPrice: positive(this.eggPrice),
                startingCost: this.startingCost,
                layingDelayMonths: this.layingAfter(this.selectedStartId),
                ...change,
            };
            const { layingDelayMonths, startingCost } = answers;
            const weeklyEggs = answers.birds * answers.eggsPerHen;
            const monthlyFeedCost = answers.birds * answers.feedPerBird;
            const monthlyEggValue = weeklyEggs * WEEKS_A_MONTH * answers.eggPrice;
            const monthlyProfit = monthlyEggValue - monthlyFeedCost;

            return {
                weeklyEggs,
                monthlyFeedCost,
                monthlyEggValue,
                monthlyProfit,
                layingDelayMonths,
                feedUntilEggs: monthlyFeedCost * layingDelayMonths,
                paybackPeriod: monthlyProfit > 0
                    ? layingDelayMonths + (startingCost + monthlyFeedCost * layingDelayMonths) / monthlyProfit
                    : null,
            };
        },

        get results() {
            return this.resultsWith();
        },

        get isProfitable() {
            return this.results.monthlyProfit > 0;
        },

        // ---------- The flock now, and with the new ones laying ----------

        get now() {
            const eggs = flock.eggsAWeek ?? flock.hens * this.eggsPerHen(this.selectedLayingId);
            const feed = flock.birds * (flock.feedPerBird ?? this.feedPerBird(this.selectedFeedId));

            return { hens: flock.hens, eggs, feed, left: eggs * WEEKS_A_MONTH * positive(this.eggPrice) - feed };
        },

        get tiles() {
            const { now, results } = this;
            const done = this.step === 'result';
            const eggs = (value) => number.format(Math.round(value));
            const growing = flock.birds - flock.hens;

            return [
                { id: 'hens', image: 'stat-hens', before: now.hens, by: positive(this.birdCount), format: eggs, note: growing > 0 ? text.others.replace(':count', growing) : text.all_laying },
                { id: 'eggs', image: 'nav-eggs', before: now.eggs, by: results.weeklyEggs, format: eggs, note: flock.eggsAWeek === null ? text.typical : text.from_eggs.replace(':count', flock.eggDays) },
                { id: 'feed', image: 'nav-feed', before: now.feed, by: results.monthlyFeedCost, format: this.money, note: flock.feedPerBird === null ? text.typical : text.from_feed.replace(':count', flock.feedDays) },
                { id: 'left', image: 'nav-savings', before: now.left, by: results.monthlyProfit, format: this.money, note: text.left_note },
            ].map(({ before, by, format, note, ...tile }) => ({
                ...tile,
                label: text.tiles[tile.id],
                value: format(done ? before + by : before),
                note: done ? text.now.replace(':value', format(before)) : note,
            }));
        },

        get tilesTitle() {
            return this.step === 'result' ? text.flock_after.replace(':birds', this.birdsLabel) : text.flock_now;
        },

        // ---------- Wording ----------

        get birdsLabel() {
            return count(this.selectedStartId === 'chick' ? words.chicks : words.hens, positive(this.birdCount));
        },

        get answers() {
            const { ask } = words;

            return [
                { step: 'birds', image: 'nav-flock', value: number.format(positive(this.birdCount)) },
                { step: 'start', image: { chick: 'stat-chicks', juvenile: 'stat-not-laying', adult: 'stat-hens' }[this.selectedStartId], value: text.start[this.selectedStartId].title },
                { step: 'room', image: 'nav-dashboard', value: this.money(positive(this.roomCost)) },
                { step: 'laying', image: 'nav-eggs', value: this.selectedLayingId === 'yours' ? text.like_yours : words.short.laying[this.selectedLayingId] },
                { step: 'feed', image: 'nav-feed', value: this.selectedFeedId === 'yours' ? text.like_yours : words.short.feed[this.selectedFeedId] },
                { step: 'price', image: 'nav-expenses', value: this.exact(positive(this.eggPrice)) },
            ].map((answer) => ({ ...answer, label: ask[answer.step] }));
        },

        eggsAWeek(perBird) {
            return words.eggs_a_week.replace(':count', number.format(Math.round(perBird * positive(this.birdCount))));
        },

        get birdsText() {
            const { eggs } = this.now;

            return this.showResults
                ? text.birds_fact
                    .replace(':hens', count(words.flock_hens, flock.hens + this.birdCount))
                    .replace(':eggs', words.eggs_a_week.replace(':count', number.format(Math.round(eggs + this.results.weeklyEggs))))
                : '';
        },

        startPrice(id) {
            return words.each.replace(':price', this.money(this.priceOf(id)));
        },

        // What their own purchases say about this age, if there were any
        startNote(id) {
            const { paidOn, layingAfter } = flock.bought[id];

            return [
                paidOn && text.paid_on.replace(':date', paidOn),
                layingAfter !== null && layingAfter >= 0.5 && text.laid_after.replace(':time', this.duration(Math.max(1, Math.round(layingAfter)))),
            ].filter(Boolean).join(' ');
        },

        get startText() {
            return text.start_fact.replace(':birds', this.birdsLabel).replace(':amount', this.money(positive(this.birdCount) * positive(this.birdPrice)));
        },

        space(perBird) {
            return number.format(perBird * positive(this.birdCount));
        },

        get spaceText() {
            return text.space
                .replace(':birds', this.birdsLabel)
                .replace(':inside', this.space(text.space_inside))
                .replace(':outside', this.space(text.space_outside));
        },

        get dozenText() {
            return words.a_dozen.replace(':price', this.exact(positive(this.eggPrice) * 12));
        },

        // ---------- What to expect ----------

        get expect() {
            const r = this.results;
            const later = r.layingDelayMonths >= 0.5;
            const time = this.duration(Math.max(1, Math.round(r.layingDelayMonths)));
            const price = positive(this.eggPrice);
            const feedEggs = price > 0 ? Math.ceil(r.monthlyFeedCost / WEEKS_A_MONTH / price) : null;
            const eggs = (value) => words.eggs_a_week.replace(':count', number.format(Math.round(value)));
            let ready = text.expect.ready_birds;

            if (later) {
                ready = text.expect.ready_later;
            } else if (this.startingCost === 0) {
                ready = text.expect.ready_nothing;
            } else if (positive(this.roomCost) > 0) {
                ready = text.expect.ready_now;
            }

            const own = flock.bought[this.selectedStartId].layingAfter !== null;

            return {
                ready: {
                    value: this.money(Math.round(this.startingCost + r.feedUntilEggs)),
                    text: ready
                        .replace(':birds', this.money(positive(this.birdCount) * positive(this.birdPrice)))
                        .replace(':room', this.money(positive(this.roomCost)))
                        .replace(':feed', this.money(Math.round(r.feedUntilEggs))),
                },
                feed: {
                    value: this.aMonth(r.monthlyFeedCost),
                    text: text.expect.feed_text.replace(':amount', this.exact(this.feedPerBird(this.selectedFeedId))),
                },
                first: {
                    value: later ? text.expect.first_later.replace(':time', time) : text.expect.first_now,
                    text: own ? text.expect.first_own : text.expect.first_typical[this.selectedStartId],
                },
                extra: {
                    value: eggs(r.weeklyEggs),
                    text: flock.soldAWeek >= 1
                        ? text.expect.extra_sold.replace(':sold', number.format(Math.round(flock.soldAWeek))).replace(':all', number.format(Math.round(this.now.eggs)))
                        : text.expect.extra_unsold,
                },
                cover: {
                    value: feedEggs === null ? '–' : eggs(feedEggs),
                    text: r.monthlyProfit > 0 ? text.expect.cover_text : text.expect.cover_short,
                },
            };
        },

        // The same birds, each laying an egg a week less or more
        get scenarios() {
            const perHen = this.eggsPerHen(this.selectedLayingId);

            return [-1, 0, 1].map((by) => {
                const eggsPerHen = clamp(perHen + by, 0, 7);
                const then = this.resultsWith({ eggsPerHen });

                return {
                    id: by,
                    title: this.eggsAWeek(eggsPerHen),
                    when: text.expect.what_if_each[by + 1],
                    payback: this.paybackLabel(then.paybackPeriod),
                    left: this.exact(then.monthlyProfit),
                };
            });
        },

        get lossesText() {
            return flock.chicksBought > 0
                ? text.expect.losses_own.replace(':bought', flock.chicksBought).replace(':kept', flock.chicksKept)
                : text.expect.losses_text;
        },

        // ---------- What would help ----------

        get ideas() {
            if (!this.showResults) {
                return [];
            }

            const r = this.results;
            const price = positive(this.eggPrice);
            const costPerEgg = r.monthlyEggValue > 0 ? (r.monthlyFeedCost / r.monthlyEggValue) * price : 0;
            const eggPrice = (Math.floor(Math.max(price, costPerEgg) * 20 + 0.001) + 1) / 20;
            const ages = Object.keys(TYPICAL).filter((id) => id !== this.selectedStartId);

            return this.rank([
                { id: 'price', label: words.idea_price.replace(':amount', this.exact(eggPrice)), change: { eggPrice }, apply: () => { this.eggPrice = eggPrice; } },
                ...ages.map((id) => ({
                    id,
                    label: text.start[id].title,
                    change: {
                        layingDelayMonths: this.layingAfter(id),
                        startingCost: this.birdCount * this.priceOf(id) + positive(this.roomCost),
                    },
                    apply: () => this.selectStart(id),
                })),
            ]);
        },
    };

    return assemble({}, stage, page);
};
