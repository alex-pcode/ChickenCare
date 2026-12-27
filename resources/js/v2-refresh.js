// Refreshes a UI v2 page's figures after something on it was saved or deleted.
//
// Opt in by giving each part that shows saved data an id and `data-refresh`. After any
// successful non-GET htmx request on such a page, the parts are fetched again and their
// *contents* replaced (the element itself stays):
//   <div id="totals" data-refresh>                 taken from the current page (location.href)
//   <div id="card" data-refresh data-refresh-src="/url">      taken from its own URL: a whole
//                                                  page or a partial (with or without the id)
//   <div id="panel" data-refresh><div data-refresh-src="/url">…   the same, when a child knows
//                                                  what the part currently shows
// Elements with an id and `data-refresh-keep` (a row being edited) are carried over untouched.
// Keep forms outside the refreshed parts. Each part gets a `v2:refreshed` event and a
// `data-refreshed` attribute; charts declared with data-v2-chart redraw themselves.
// `data-refresh-synced` (with an id) is for boards whose own saves already return them whole: they
// are only fetched again after an offline save was sent, and not while something is being typed there.
// On these pages a JSON 422 is not swapped into the page, it arrives as a response error.

import { cancelSwap, onHtmx, requestOf, responseOf } from './htmx-adapter.js';

const REGIONS = '[data-refresh][id]';
let latest = 0;

const regions = () => [...document.querySelectorAll(REGIONS)];

const syncedBoards = () => [...document.querySelectorAll('[data-refresh-synced][id]')]
    .filter((board) => !board.contains(document.activeElement) || !document.activeElement.matches('input, select, textarea'));

const sourceOf = (region) =>
    region.dataset.refreshSrc ?? region.querySelector(':scope > [data-refresh-src]')?.dataset.refreshSrc ?? window.location.href;

async function load(url) {
    // No Accept: text/html, so the service worker can't answer with an old saved page
    const response = await fetch(url, { cache: 'no-store', credentials: 'same-origin' });

    // A redirect means we got another page, such as the login
    if (!response.ok || response.redirected || !(response.headers.get('Content-Type') ?? '').includes('text/html')) {
        throw new Error('refresh failed');
    }

    return response.text();
}

function contentFor(html, id) {
    const parsed = new DOMParser().parseFromString(html, 'text/html');

    return parsed.getElementById(id) ?? (/<html[\s>]/i.test(html) ? null : parsed.body);
}

// Lets a delayed swap (a row fading out) finish before its surroundings are replaced
async function swapsFinished() {
    for (let i = 0; i < 60 && document.querySelector('.htmx-swapping, .htmx-settling'); i++) {
        await new Promise((resolve) => setTimeout(resolve, 50));
    }
}

function focusKey(element) {
    if (element.id) {
        return `#${CSS.escape(element.id)}`;
    }

    const scope = element.closest('[id]');
    const name = ['aria-label', 'hx-get', 'name', 'href'].find((attribute) => element.hasAttribute(attribute));

    return scope && name ? `#${CSS.escape(scope.id)} [${name}="${CSS.escape(element.getAttribute(name))}"]` : null;
}

function replaceContent(region, source) {
    const next = document.importNode(source, true);
    const kept = [...region.querySelectorAll('[data-refresh-keep][id]')];
    const slots = kept.map((element) => next.querySelector(`#${CSS.escape(element.id)}`));

    // Nowhere to put the open row: leave this part alone rather than lose what was typed
    if (slots.includes(null)) {
        return;
    }

    const focused = region.contains(document.activeElement) ? document.activeElement : null;
    const key = focused && focusKey(focused);

    region.querySelectorAll('canvas').forEach((canvas) => window.Chart?.getChart(canvas)?.destroy());
    kept.forEach((element, i) => slots[i].replaceWith(element));
    region.dataset.refreshed = '';
    region.replaceChildren(...next.childNodes);

    window.htmx.process(region);
    region.dispatchEvent(new CustomEvent('v2:refreshed', { bubbles: true }));

    if (focused) {
        (focused.isConnected ? focused : key && document.querySelector(key))?.focus({ preventScroll: true });
    }
}

async function refresh(synced = false) {
    const run = ++latest;
    const wanted = [...regions(), ...(synced ? syncedBoards() : [])].map((region) => ({ id: region.id, url: sourceOf(region) }));
    let pages;

    try {
        const urls = [...new Set(wanted.map(({ url }) => url))];
        pages = new Map(await Promise.all(urls.map(async (url) => [url, await load(url)])));
    } catch {
        return false;
    }

    await swapsFinished();

    if (run !== latest) {
        return false;
    }

    // Sorted, paged or switched in the meantime: what was fetched no longer fits
    if (wanted.some(({ id, url }) => document.getElementById(id) && sourceOf(document.getElementById(id)) !== url)) {
        return refresh(synced);
    }

    wanted.forEach(({ id, url }) => {
        const region = document.getElementById(id);
        const source = region && contentFor(pages.get(url), id);

        if (source) {
            replaceContent(region, source);
        }
    });

    return true;
}

// Which part a request changes, noted while its target is still on the page
const changedBy = new WeakMap();

onHtmx('beforeRequest', (event) => {
    const { element, target } = requestOf(event);

    if (element) {
        changedBy.set(element, target?.closest?.(REGIONS) ?? null);
    }
});

onHtmx('afterRequest', async (event) => {
    const { element, verb, boosted } = requestOf(event);

    if (!responseOf(event).ok || !verb || boosted || verb === 'get' || regions().length === 0) {
        return;
    }

    // A dialog closes itself and drops focus on the body: put it back near what changed
    const fromDialog = element?.closest?.('[role="dialog"]');
    const changed = fromDialog ? changedBy.get(element) : null;

    if ((await refresh()) && changed && document.activeElement === document.body) {
        changed.tabIndex = -1;
        changed.focus({ preventScroll: true });
    }
});

// The app shows 422 answers by swapping them in, which would put JSON into the page.
// Listens on window so that it runs after that handler on document.
onHtmx('beforeSwap', (event) => {
    const response = responseOf(event);

    if (response.status === 422 && regions().length > 0 && (response.header('Content-Type') ?? '').includes('json')) {
        cancelSwap(event);
    }
}, window);

// For saves made with fetch() rather than htmx: document.dispatchEvent(new CustomEvent('v2:refresh'))
document.addEventListener('v2:refresh', (event) => {
    const synced = event.detail?.synced === true;

    if (regions().length > 0 || (synced && syncedBoards().length > 0)) {
        void refresh(synced);
    }
});
