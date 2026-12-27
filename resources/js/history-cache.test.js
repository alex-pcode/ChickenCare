import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';

// The module registers an htmx extension and listens on the document as it loads, so the
// functions are read out of it here rather than imported
const source = readFileSync(new URL('./history-cache.js', import.meta.url), 'utf8');
const [forgetSavedPages, forgetOtherSignIns, markMadeByAlpine, showWhatWasChosen] = new Function(`
    const USER_KEY = 'chickencare:user';
    const MARK = 'data-made-by-alpine';
    ${source.slice(source.indexOf('export function forgetSavedPages'), source.indexOf("onHtmx('beforeHistorySave'")).replaceAll('export ', '')}
    return [forgetSavedPages, forgetOtherSignIns, markMadeByAlpine, showWhatWasChosen];
`)();

function storageWith(entries) {
    const storage = Object.create({
        getItem(key) { return Object.hasOwn(this, key) ? this[key] : null; },
        setItem(key, value) { this[key] = String(value); },
        removeItem(key) { delete this[key]; },
    });

    return Object.assign(storage, entries);
}

const page = ({ signedOut = false, user } = {}) => ({
    querySelector: (selector) => {
        if (selector === '[data-signed-out]') return signedOut ? {} : null;

        return user ? { dataset: { user } } : null;
    },
});

const saved = { 'htmx-history-index': '["a"]', 'htmx-history-a': '{}' };
const nothingShared = [storageWith({}), async () => {}];

test('only saved pages and placeholders are forgotten', () => {
    const storage = storageWith({ ...saved, 'chickencare:skel:/app/account/__skeleton': '<b>Name</b>', 'chickencare:ui': 'v2' });
    forgetSavedPages(storage);

    assert.deepEqual(Object.keys(storage), ['chickencare:ui']);
});

test('saved pages last as long as the sign-in they were made in', () => {
    const storage = storageWith(saved);
    const left = () => Object.keys(storage).filter((key) => key.startsWith('htmx-history-')).length;

    // The same user, and a page that says nothing (offline, an error), keep them
    forgetOtherSignIns(page({ user: '1' }), storage, ...nothingShared);
    forgetOtherSignIns(page({ user: '1' }), storage, ...nothingShared);
    forgetOtherSignIns(page(), storage, ...nothingShared);
    assert.equal(left(), 2);

    forgetOtherSignIns(page({ user: '2' }), storage, ...nothingShared);
    assert.equal(left(), 0);

    Object.assign(storage, saved);
    forgetOtherSignIns(page({ signedOut: true }), storage, ...nothingShared);
    assert.equal(left(), 0);
    assert.equal(storage.getItem('chickencare:user'), null);
});

test('pages saved by the service worker go when the sign-in ends, also from a new tab', () => {
    const shared = storageWith({});
    let forgotten = 0;
    const open = (documentObject) => forgetOtherSignIns(documentObject, storageWith({}), shared, async () => { forgotten += 1; });

    open(page({ user: '1' }));
    open(page({ user: '1' }));
    open(page());
    assert.equal(forgotten, 0);

    open(page({ user: '2' }));
    assert.equal(forgotten, 1);

    open(page({ signedOut: true }));
    assert.equal(forgotten, 2);
});

test('what Alpine makes from a template is marked, and only that', () => {
    const element = () => ({ marked: false, setAttribute() { this.marked = true; }, removeAttribute() { this.marked = false; } });
    const [looped, conditional, teleported, noLongerMade] = [element(), element(), element(), element()];
    noLongerMade.marked = true;

    const templates = [
        { _x_lookup: new Map([['a', looped]]) },
        { _x_currentIfEl: conditional },
        { _x_teleport: teleported },
        {},
    ];

    markMadeByAlpine({ querySelectorAll: (selector) => (selector === 'template' ? templates : [noLongerMade]) });

    assert.deepEqual([looped, conditional, teleported, noLongerMade].map(({ marked }) => marked), [true, true, true, false]);
});

test('a menu goes back to what its page was showing', () => {
    const menu = (dataset, values, selected) => {
        const options = values.map((value) => ({ value, selected: value === selected, toggleAttribute(name, on) { this[name] = on; } }));

        return { name: 'period', dataset, options, removeAttribute(name) { this.removed = name; }, shown: () => options.filter((option) => option.selected).map(({ value }) => value) };
    };
    const shownAfter = (select, search) => {
        showWhatWasChosen({ querySelectorAll: () => [select] }, search);
        assert.equal(select.removed, 'data-htmx-history-value');

        return select.shown();
    };

    assert.deepEqual(shownAfter(menu({ fromUrl: '' }, ['', '2025', '2025-04'], '2025-04'), '?period=2025&page=2'), ['2025']);
    assert.deepEqual(shownAfter(menu({ fromUrl: '' }, ['', '2025', '2025-04'], '2025-04'), ''), ['']);
    assert.deepEqual(shownAfter(menu({ chosen: '7' }, ['7', '30'], '30'), '?view=30'), ['7']);
});
