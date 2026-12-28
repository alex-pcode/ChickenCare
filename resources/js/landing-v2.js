const MOODS = [
    { upTo: 0.7, image: 'coin' },
    { upTo: 1.1, image: 'happy' },
    { upTo: 2.5, image: 'shrug' },
    { upTo: Infinity, image: 'wallet' },
];

/**
 * State for the v2 homepage. All cost maths is delegated to viabilityCalculator,
 * so this page can never disagree with the full calculator on /costs. `text` is
 * `js` from the landing.php language file: the words that change while the page is used.
 */
window.landingV2 = function landingV2(defaults, options, text) {
    const engine = window.viabilityCalculator(defaults, { js: options });
    const plurals = new Intl.PluralRules(text.locale);

    return {
        text,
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

            const { image } = MOODS.find(({ upTo }) => ratio <= upTo);

            return { image, verdict: text.moods[image] };
        },

        get henLabel() {
            return this.counted(text.hens, this.hens);
        },

        counted(forms, count) {
            return (forms[plurals.select(count)] ?? forms.other).replace(':count', count);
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
