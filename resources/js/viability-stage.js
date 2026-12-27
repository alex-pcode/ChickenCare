// What the viability pages share: the questions one by one, the money landscape (spending
// digs a hole, egg money builds a hill), and the wording around it. A page adds `results`
// (monthlyFeedCost, monthlyProfit, layingDelayMonths, paybackPeriod), `startingCost`,
// `birdsLabel`, `showResults` and `isProfitable`.

const HORIZONS = [12, 24, 36, 60, 120];
const TICK_STEP = { 12: 6, 24: 12, 36: 12, 60: 12, 120: 24 };

// The plot inside its box, in percent
const LEFT = 4;
const RIGHT = 95;
const TOP = 18;
const BOTTOM = 74;
const FLAT_GROUND = 76; // where the ground lies while the questions are asked

export const clamp = (value, low, high) => Math.min(high, Math.max(low, value));
const reducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

function balanceAt(view, month) {
    const growing = Math.min(month, view.delay);

    return -view.start - view.feed * growing + view.profit * (month - growing);
}

function landscape(view) {
    const end = balanceAt(view, view.horizon);
    const turn = balanceAt(view, view.delay);
    let high = Math.max(end, 0);
    let deep = Math.max(view.start, -turn, -end, 0);

    if (high === 0 && deep === 0) {
        deep = 1;
    }

    // Always leaves room for the hen above the ground and for a hole below it
    high = Math.max(high, deep * 0.6);
    deep = Math.max(deep, high * 0.4);

    const x = (month) => LEFT + (month / view.horizon) * (RIGHT - LEFT);
    const y = (money) => (1 - view.flat) * (TOP + ((high - money) / (high + deep)) * (BOTTOM - TOP)) + view.flat * FLAT_GROUND;

    return { x, y, end, turn, ground: y(0) };
}

// Object.assign would run the getters; this keeps them live
export function assemble(target, ...parts) {
    return parts.reduce((page, part) => Object.defineProperties(page, Object.getOwnPropertyDescriptors(part)), target);
}

export function createStage(steps, translations, words) {
    const locale = translations.js?.locale ?? 'en-US';
    const plural = new Intl.PluralRules(locale);
    const number = new Intl.NumberFormat(locale, { maximumFractionDigits: 1 });

    // The short symbol: Serbian would otherwise write US$ after every number
    const dollars = (value, digits) => new Intl.NumberFormat(locale, {
        style: 'currency',
        currency: 'USD',
        currencyDisplay: 'narrowSymbol',
        minimumFractionDigits: digits,
        maximumFractionDigits: digits,
    }).format(value).replace('-', '−');

    const count = (forms, value) => {
        const rounded = Math.round(value * 10) / 10;

        return (forms[plural.select(rounded)] ?? forms.other).replace(':count', number.format(rounded));
    };

    let frame = null;

    const stage = {
        view: { start: 0, feed: 0, profit: 0, delay: 0, horizon: 12, hen: 0, flat: 1 },
        scrub: null,
        steps,
        step: steps[0],
        finished: false,

        // Call from init(), once the answers are filled in
        settle() {
            this.view = this.scene;
            this.$watch('sceneKey', () => this.travel(this.step === 'result' ? 700 : 450));
        },

        destroy() {
            cancelAnimationFrame(frame);
        },

        // ---------- One question at a time ----------

        go(step) {
            if (step === 'result') {
                if (!this.showResults) {
                    return;
                }

                this.finished = true;
            }

            this.step = step;
            // x-show reveals on the next frame, and what is hidden can't take the focus
            this.$nextTick(() => requestAnimationFrame(() => {
                document.getElementById(`vv2-ask-${step}`)?.focus({ preventScroll: true });

                if (this.$refs.stage.getBoundingClientRect().top < 0) {
                    this.$refs.stage.scrollIntoView({ behavior: reducedMotion() ? 'auto' : 'smooth' });
                }
            }));
        },

        // Once there is a result, changing an answer leads straight back to it
        next() {
            this.go(this.finished ? 'result' : steps[steps.indexOf(this.step) + 1] ?? 'result');
        },

        back() {
            this.go(steps[Math.max(0, steps.indexOf(this.step) - 1)]);
        },

        stepLeft(index) {
            return LEFT + ((index + 0.5) / steps.length) * (RIGHT - LEFT);
        },

        get progressText() {
            return words.progress.replace(':step', steps.indexOf(this.step) + 1).replace(':total', steps.length);
        },

        // ---------- Landscape ----------

        get target() {
            const r = this.results;
            const payback = r.paybackPeriod;
            const horizon = payback === null
                ? HORIZONS[0]
                : HORIZONS.find((months) => payback <= months * 0.85) ?? Math.ceil(payback / 0.8 / 12) * 12;

            return {
                start: Math.max(0, this.startingCost || 0),
                feed: r.monthlyFeedCost,
                profit: r.monthlyProfit,
                delay: r.layingDelayMonths,
                horizon,
                hen: payback ?? horizon * 0.62,
            };
        },

        // What the landscape shows: flat ground and a walking hen until there is a result
        get scene() {
            if (this.step === 'result') {
                return { ...this.target, flat: 0 };
            }

            const index = steps.indexOf(this.step);
            const progress = this.finished || index < 0 ? 0.5 : (index + 0.5) / steps.length;

            return { start: 0, feed: 0, profit: 0, delay: 0, horizon: 12, hen: 12 * progress, flat: 1 };
        },

        get sceneKey() {
            return JSON.stringify(this.scene);
        },

        travel(duration) {
            const from = { ...this.view };
            const to = this.scene;

            cancelAnimationFrame(frame);
            this.scrub = null;

            if (reducedMotion()) {
                this.view = to;
                return;
            }

            const started = performance.now();
            const step = (now) => {
                const progress = clamp((now - started) / duration, 0, 1);
                const eased = 1 - (1 - progress) ** 4;

                this.view = progress === 1
                    ? to
                    : Object.fromEntries(Object.keys(to).map((key) => [key, from[key] + (to[key] - from[key]) * eased]));

                if (progress < 1) {
                    frame = requestAnimationFrame(step);
                }
            };

            frame = requestAnimationFrame(step);
        },

        get land() {
            return landscape(this.view);
        },

        get landPath() {
            const { x, y, end, turn, ground } = this.land;
            const v = this.view;

            return `M${x(0)} ${ground}L${x(0)} ${y(-v.start)}L${x(v.delay)} ${y(turn)}L${x(v.horizon)} ${y(end)}L${x(v.horizon)} ${ground}Z`;
        },

        // `from` 0 is the sky, `to` 100 the bottom
        clipPath(from, to) {
            return `M0 ${from}H100V${to}H0Z`;
        },

        get henStyle() {
            return { left: `${clamp(this.land.x(this.view.hen), 9, 91)}%`, top: `${this.land.ground}%` };
        },

        get startStyle() {
            return { left: `${LEFT}%`, top: `${this.land.y(-this.view.start)}%` };
        },

        get endStyle() {
            return { right: `${100 - RIGHT}%`, top: `${this.land.y(this.land.end)}%` };
        },

        get firstEggsStyle() {
            return { left: `${this.land.x(this.view.delay)}%`, top: `${this.land.y(this.land.turn)}%` };
        },

        get showsFirstEggs() {
            return this.target.delay > 0 && this.target.delay / this.target.horizon >= 0.13;
        },

        get endBalance() {
            return balanceAt(this.target, this.target.horizon);
        },

        get ticks() {
            const { horizon } = this.target;
            const step = TICK_STEP[horizon] ?? Math.ceil(horizon / 48) * 12;
            const months = [];

            for (let month = 0; month <= horizon; month += step) {
                months.push(month);
            }

            return months.map((month) => ({
                month,
                label: month === 0 ? words.today : this.duration(month),
                left: LEFT + (month / horizon) * (RIGHT - LEFT),
                last: month === horizon,
            }));
        },

        // ---------- Reading a month off the landscape ----------

        scrubTo(event) {
            if (this.step !== 'result') {
                return;
            }

            const box = this.$refs.chart.getBoundingClientRect();
            const percent = ((event.clientX - box.left) / box.width) * 100;

            this.scrub = Math.round(clamp((percent - LEFT) / (RIGHT - LEFT), 0, 1) * this.target.horizon);
        },

        scrubBy(months) {
            this.scrub = clamp((this.scrub ?? 0) + months, 0, this.target.horizon);
        },

        get scrubText() {
            const month = this.scrub ?? 0;

            return `${words.month.replace(':count', month)}: ${this.money(balanceAt(this.target, month))}`;
        },

        get scrubLeft() {
            return this.land.x(this.scrub ?? 0);
        },

        get scrubTop() {
            return this.land.y(balanceAt(this.view, this.scrub ?? 0));
        },

        // ---------- Wording ----------

        // Cents only where they matter
        money(value) {
            const whole = Math.abs(value) >= 100 || Number.isInteger(value);

            return dollars(whole ? Math.round(value) || 0 : value, whole ? 0 : 2);
        },

        exact(value) {
            return dollars(Math.abs(value) < 0.005 ? 0 : value, 2);
        },

        number(value) {
            return number.format(value);
        },

        duration(months) {
            return months >= 24 || months === 12 ? count(words.years, months / 12) : count(words.months, months);
        },

        paybackLabel(payback) {
            if (payback === null) {
                return translations.js?.payback?.never ?? 'Never';
            }

            return payback < 0.05 ? words.day_one : this.duration(payback);
        },

        // The sentence in three parts, so the part that matters can be coloured
        get answer() {
            const { monthlyProfit, paybackPeriod } = this.results;
            let template = words.answer.payback;
            let key = '';

            if (Math.abs(monthlyProfit) < 0.005) {
                template = words.answer.even;
            } else if (monthlyProfit < 0) {
                template = words.answer.loss;
                key = this.money(-monthlyProfit);
            } else if (paybackPeriod < 0.05) {
                template = words.answer.day_one;
            } else {
                key = this.duration(paybackPeriod);
            }

            const [before, after = ''] = template.replace(':birds', this.birdsLabel).split(':key');

            return { before, key, after };
        },

        get hen() {
            if (this.step !== 'result') {
                return 'thinking';
            }

            return this.isProfitable ? 'happy' : 'shrug';
        },

        // ---------- Controls ----------

        changeBirds(by) {
            this.birdCount = clamp((Math.round(this.birdCount) || 0) + by, 1, 100);
        },

        get priceFill() {
            return `${clamp(((this.eggPrice || 0) - 0.05) / 0.95, 0, 1) * 100}%`;
        },

        aMonth(value) {
            return words.a_month.replace(':amount', this.money(value || 0));
        },

        // ---------- What would help ----------

        // Every idea has a `change` for resultsWith(); the ones that help come back, best first
        rank(ideas) {
            const now = this.results;

            return ideas
                .map((idea) => {
                    const then = this.resultsWith(idea.change);
                    const inMoney = now.paybackPeriod === null || then.paybackPeriod === null;

                    return {
                        ...idea,
                        gain: inMoney ? then.monthlyProfit - now.monthlyProfit : now.paybackPeriod - then.paybackPeriod,
                        to: inMoney ? words.a_month.replace(':amount', this.money(then.monthlyProfit)) : this.paybackLabel(then.paybackPeriod),
                    };
                })
                .filter((idea) => idea.gain >= 0.05)
                .sort((a, b) => b.gain - a.gain);
        },
    };

    return { stage, count, number };
}
