// Egg logger on the v2 dashboard. The number is the day's total, so saving
// again corrects a day instead of adding to it.
const MAX_EGGS = 1000;

const WAVE_KEY = 'dashboardWelcomeShownAt';
const WAVE_COOLDOWN = 6 * 60 * 60 * 1000;

// The overview chicken waves on the first visit after login, then at most every
// six hours. It shares its key with the original dashboard, so only one of them waves.
window.waveHello = (image, animation, force) => {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }

    try {
        const last = Number.parseInt(localStorage.getItem(WAVE_KEY) ?? '0', 10) || 0;

        if (!force && Date.now() - last <= WAVE_COOLDOWN) {
            return;
        }

        localStorage.setItem(WAVE_KEY, String(Date.now()));
    } catch {
        // Without storage there is no cooldown, so only wave after a login
        if (!force) {
            return;
        }
    }

    image.src = animation;
};

// The board is replaced after a save, so the new one needs to know where the goal stood.
let goalBeforeSave = null;

window.eggLogger = (config) => ({
    days: config.days,
    text: config.text,
    selected: config.days.length - 1,
    count: config.days[config.days.length - 1].total ?? 0,
    goal: config.goal ?? null,
    goalFrom: null,
    gained: 0,
    milestone: '',

    init() {
        const before = goalBeforeSave;
        goalBeforeSave = null;

        if (!this.goal?.justSaved || before === null || this.goal.eggs <= before) {
            return;
        }

        // Start where the goal stood, then let the saved eggs land
        this.goalFrom = before;
        this.gained = this.goal.eggs - before;
        setTimeout(() => {
            this.goalFrom = null;
            this.milestone = this.milestoneBetween(before, this.goal.eggs);
        }, 350);
    },

    get day() {
        return this.days[this.selected];
    },

    get changed() {
        return this.count !== this.day.total;
    },

    // Where the goal ends up with the number that is showing now
    get goalEggs() {
        return this.goal.eggs - (this.day.total ?? 0) + this.count;
    },

    get goalSaved() {
        return this.goalFrom ?? Math.min(this.goal.eggs, this.goalEggs);
    },

    get goalAdded() {
        return this.goalEggs - this.goalSaved;
    },

    get goalGain() {
        return this.changed ? this.goalAdded : this.gained;
    },

    get goalProgress() {
        return this.text.goalProgress
            .replace(':eggs', this.number(this.goalEggs))
            .replace(':goal', this.number(this.goal.target));
    },

    get goalNote() {
        const left = this.goal.target - this.goalEggs;

        return left > 0 ? this.plural(this.text.goalLeft, left) : this.text.milestones[100];
    },

    goalWidth(eggs) {
        return `${Math.min(100, (eggs / this.goal.target) * 100)}%`;
    },

    milestoneBetween(before, after) {
        const passed = [100, 75, 50, 25].find((percent) => {
            const eggs = (this.goal.target * percent) / 100;

            return before < eggs && after >= eggs;
        });

        return passed ? this.text.milestones[passed] : '';
    },

    rememberGoal() {
        goalBeforeSave = this.goal?.eggs ?? null;
    },

    number(value) {
        return new Intl.NumberFormat(document.documentElement.lang || 'en').format(value);
    },

    get buttonText() {
        if (!this.changed) {
            return this.text.saved;
        }

        return this.plural(this.day.total === null ? this.text.save : this.text.change, this.count);
    },

    select(index) {
        this.selected = index;
        this.count = this.day.total ?? 0;
        this.$root.querySelector('#dv2-logger-errors')?.replaceChildren();
    },

    set(value) {
        this.milestone = '';
        this.count = Math.min(MAX_EGGS, Math.max(this.day.detailed, value));
    },

    type(value) {
        // No lower limit while typing: "12" passes through "1" first.
        const number = Number.parseInt(value, 10);
        this.count = Number.isNaN(number) ? 0 : Math.min(MAX_EGGS, Math.max(0, number));
    },

    // Forms follow Laravel's order: one|other, or one|few|many.
    plural(forms, count) {
        const category = new Intl.PluralRules(document.documentElement.lang || 'en').select(count);
        const index = { one: 0, few: 1 }[category] ?? forms.length - 1;

        return (forms[index] ?? forms[0]).replace(':count', this.number(count));
    },
});
