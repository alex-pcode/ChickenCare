// Back and forward. htmx 4 would ask the server for the page again; its hx-history-cache
// extension keeps copies of recent pages in sessionStorage instead, as htmx 2 did by itself.
// It has to be imported after htmx.
//
// Two things about the copies are looked after here:
// - Alpine runs each x-teleport, x-for and x-if again when a copy is put back, so what they had
//   made when it was saved would be there twice: marked when saving, dropped before the copy is
//   put back (Alpine would also fail on it there, outside the scope it was written for).
// - They must not outlive the sign-in they were made in (they hold the pages and what was typed).

import 'htmx.org/dist/ext/hx-history-cache.js';
import { onHtmx } from './htmx-adapter.js';
import { forgetWorkerPages } from './ui-version.js';

const MARK = 'data-made-by-alpine';
const USER_KEY = 'chickencare:user';

export function forgetSavedPages(storage) {
    Object.keys(storage)
        .filter((key) => key.startsWith('htmx-history-') || key.startsWith('chickencare:skel:'))
        .forEach((key) => storage.removeItem(key));
}

// Signed-out pages say so, and pages of the app say whose they are
function signInEnded(documentObject, storage) {
    if (documentObject.querySelector('[data-signed-out]')) {
        storage.removeItem(USER_KEY);

        return true;
    }

    const user = documentObject.querySelector('#main-content[data-user]')?.dataset.user;

    if (!user) {
        return false;
    }

    const previous = storage.getItem(USER_KEY);
    storage.setItem(USER_KEY, user);

    return previous !== null && previous !== user;
}

// The tab's copies and the service worker's pages are tracked apart: other tabs share only the latter
export function forgetOtherSignIns(
    documentObject = document,
    tabStorage = sessionStorage,
    sharedStorage = localStorage,
    forgetShared = forgetWorkerPages,
) {
    try {
        if (signInEnded(documentObject, tabStorage)) {
            forgetSavedPages(tabStorage);
        }

        if (signInEnded(documentObject, sharedStorage)) {
            forgetShared().catch(() => null);
        }
    } catch {
        // No storage, so nothing was saved either
    }
}

// What Alpine made from a <template>, and will make again
export function markMadeByAlpine(documentObject = document) {
    const made = new Set();

    documentObject.querySelectorAll('template').forEach((template) => {
        template._x_lookup?.forEach((element) => made.add(element));
        [template._x_currentIfEl, template._x_teleport].forEach((element) => element && made.add(element));
    });

    documentObject.querySelectorAll(`[${MARK}]`).forEach((element) => made.has(element) || element.removeAttribute(MARK));
    made.forEach((element) => element.setAttribute(MARK, ''));
}

onHtmx('beforeHistorySave', () => {
    // A loading placeholder must not be part of the copy
    window.ChickenCare.skeletons.hideAll();

    markMadeByAlpine();
});

onHtmx('historyCacheHit', (evt) => {
    const { item } = evt.detail;
    const saved = new DOMParser().parseFromString(item.content, 'text/html');

    saved.querySelectorAll(`[${MARK}]`).forEach((element) => element.remove());
    // The copy was made while the tapped link still showed that its page was on the way
    saved.querySelectorAll('.htmx-request').forEach((element) => element.classList.remove('htmx-request'));
    item.content = saved.body.outerHTML;
});

// htmx 2 kept keyboard focus on the same control through Back and Forward
let focused = null;

onHtmx('beforeHistoryRestore', () => {
    focused = document.activeElement?.id || null;
});

onHtmx('afterHistoryRestore', () => {
    if (focused) document.getElementById(focused)?.focus({ preventScroll: true });
});

onHtmx('afterSwap', () => forgetOtherSignIns());

forgetOtherSignIns();
