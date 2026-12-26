const MOODS = [
    { upTo: 0.7, image: 'coin', verdict: 'Your hens are undercutting the shop.' },
    { upTo: 1.1, image: 'happy', verdict: 'About what a shop egg costs. Tastes better.' },
    { upTo: 2.5, image: 'shrug', verdict: 'Dearer than the shop. Still worth it.' },
    { upTo: Infinity, image: 'wallet', verdict: "That's a luxury egg. Maybe frame it." },
];

/**
 * State for the v2 homepage. All cost maths is delegated to viabilityCalculator,
 * so this page can never disagree with the full calculator on /costs.
 */
window.landingV2 = function landingV2(defaults, options) {
    const engine = window.viabilityCalculator(defaults, { js: options });

    return {
        menuOpen: false,

        hens: defaults.birdCount,
        setup: defaults.startingCost,
        feed: 'standard',
        calcSeen: false,
        dragged: false,
        touched: false,

        carton: Array.from({ length: 12 }, (_, index) => index < 4),
        week: [6, 5, 7, 6, 4, 7],
        logged: false,

        init() {
            const stamp = () => {
                if (!this.calcSeen || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                    return;
                }

                this.$refs.stamp?.animate(
                    [{ transform: 'rotate(-7deg) scale(1.14)' }, { transform: 'rotate(-7deg) scale(1)' }],
                    { duration: 220, easing: 'cubic-bezier(0.2, 0.9, 0.3, 1.2)' },
                );
            };

            this.$watch('price', stamp);
        },

        get estimate() {
            engine.birdCount = this.hens;
            engine.startingCost = this.setup;
            engine.selectedFeedId = this.feed;

            const { totalFirstYearCost, monthlyEggProduction, layingMonths } = engine.results;
            const eggs = monthlyEggProduction * layingMonths;

            return { total: totalFirstYearCost, eggs, costPerEgg: totalFirstYearCost / eggs };
        },

        get price() {
            return engine.formatUsd(this.estimate.costPerEgg);
        },

        get total() {
            return `$${Math.round(this.estimate.total).toLocaleString('en-US')}`;
        },

        get mood() {
            const ratio = this.estimate.costPerEgg / defaults.eggPrice;

            return MOODS.find(({ upTo }) => ratio <= upTo);
        },

        get henLabel() {
            return this.hens === 1 ? '1 hen' : `${this.hens} hens`;
        },

        get eggsToday() {
            return this.carton.filter(Boolean).length;
        },

        toggleEgg(index) {
            this.carton[index] = !this.carton[index];
            this.logged = false;
        },
    };
};
