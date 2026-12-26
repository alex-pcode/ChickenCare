// Chart.js colours, fonts, grid and tooltip for UI v2. Series order is fixed (violet, amber,
// teal, plum) and validated for colour blindness and 3:1 against the card in both themes.
// Yolk fails 3:1 on white, so it is a highlight colour, not a series.
const FONT = "'Fraunces', 'Inter', system-ui, sans-serif";

const PALETTES = {
    light: {
        series: ['#4f46e5', '#c98500', '#0d9488', '#7a3b9a'],
        text: '#1a1440', muted: '#575078', card: '#ffffff', grid: '#e6e3f5', yolk: '#ffc83d',
    },
    dark: {
        series: ['#8179f5', '#c98500', '#0d9488', '#b65fc0'],
        text: '#f1efff', muted: '#b6b0d8', card: '#1e1844', grid: '#352d66', yolk: '#ffc83d',
    },
};

const colors = () => PALETTES[document.documentElement.classList.contains('dark') ? 'dark' : 'light'];

const isPlainObject = (value) => Object.prototype.toString.call(value) === '[object Object]';

// Later wins. Returns new objects, so the caller's config can be themed again.
function merge(base, over) {
    const result = { ...base };

    Object.entries(over ?? {}).forEach(([key, value]) => {
        if (value === null || value === undefined) {
            return;
        }

        result[key] = isPlainObject(value) ? merge(isPlainObject(result[key]) ? result[key] : {}, value) : value;
    });

    return result;
}

const alpha = (hex, opacity) => hex + Math.round(opacity * 255).toString(16).padStart(2, '0');

function paint(dataset, index, type, data, c) {
    const slot = (i) => c.series[i] ?? c.muted;
    const color = slot(index);
    const kind = dataset.type ?? type;

    if (kind === 'pie' || kind === 'doughnut') {
        return { ...dataset, backgroundColor: (data.labels ?? []).map((_, i) => slot(i)), borderColor: c.card, borderWidth: 2 };
    }

    if (kind === 'bar') {
        return { borderRadius: 4, ...dataset, backgroundColor: color, borderColor: color, borderWidth: 0 };
    }

    return {
        ...dataset,
        borderColor: color,
        backgroundColor: alpha(color, 0.14),
        borderWidth: 2,
        pointBackgroundColor: color,
        pointBorderColor: color,
    };
}

function theme(config) {
    const c = colors();
    const type = config.type;
    const round = type === 'pie' || type === 'doughnut';
    const font = { family: FONT, size: 12 };

    const axis = () => ({
        grid: { color: c.grid },
        border: { display: false },
        ticks: { color: c.muted, font },
        title: { color: c.muted, font },
    });

    const base = {
        responsive: true,
        maintainAspectRatio: false,
        color: c.text,
        plugins: {
            legend: { labels: { color: c.text, font, usePointStyle: true, boxWidth: 8, boxHeight: 8 } },
            tooltip: {
                backgroundColor: c.text,
                titleColor: c.card,
                bodyColor: c.card,
                titleFont: { family: FONT, size: 13, weight: '600' },
                bodyFont: { family: FONT, size: 13 },
                cornerRadius: 12,
                padding: 12,
            },
        },
    };

    // Every axis the chart names, so extra ones (y1) are themed too
    if (!round) {
        const keys = new Set(['x', 'y', ...Object.keys(config.options?.scales ?? {})]);
        base.scales = Object.fromEntries([...keys].map((key) => [key, axis()]));
    }

    const options = merge(base, config.options);

    // A grid across the category axis only adds noise
    if (!round) {
        const category = options.indexAxis === 'y' ? 'y' : 'x';
        options.scales[category].grid = { ...options.scales[category].grid, display: false };
    }

    const data = config.data ?? {};

    return {
        ...config,
        data: { ...data, datasets: (data.datasets ?? []).map((dataset, i) => paint(dataset, i, type, data, c)) },
        options,
    };
}

// Raw configs by canvas, so a light/dark switch can redraw them
const drawn = new Map();

function create(canvas, config) {
    window.Chart.getChart(canvas)?.destroy();
    drawn.set(canvas, config);

    return new window.Chart(canvas.getContext('2d'), theme(config));
}

let wasDark = document.documentElement.classList.contains('dark');

new MutationObserver(() => {
    const isDark = document.documentElement.classList.contains('dark');

    if (isDark === wasDark) {
        return;
    }

    wasDark = isDark;
    drawn.forEach((config, canvas) => (canvas.isConnected ? create(canvas, config) : drawn.delete(canvas)));
}).observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });

window.v2Chart = { colors, theme, create };
