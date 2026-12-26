// Egg calendar. After a day is picked, move to its panel: on a phone the panel
// sits above the calendar, so the change would otherwise happen out of sight.
window.revealEggDay = (title) => {
    title.focus({ preventScroll: true });

    const { top, bottom } = title.getBoundingClientRect();

    if (top >= 0 && bottom <= window.innerHeight * 0.6) {
        return;
    }

    const isCalm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    title.closest('.ev2-day')?.scrollIntoView({ block: 'start', behavior: isCalm ? 'auto' : 'smooth' });
};
