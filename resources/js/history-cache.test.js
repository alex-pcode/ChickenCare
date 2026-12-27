import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';

// The module registers an htmx extension and listens on the document as it loads, so the two
// functions are read out of it here rather than imported
const source = readFileSync(new URL('./history-cache.js', import.meta.url), 'utf8');
const [forgetSavedPages, forgetOtherSignIns] = new Function(`
    const USER_KEY = 'chickencare:user';
    ${source.slice(source.indexOf('export function forgetSavedPages'), source.indexOf("onHtmx('beforeHistorySave'")).replaceAll('export ', '')}
    return [forgetSavedPages, forgetOtherSignIns];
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

test('only the pages saved for Back are forgotten', () => {
    const storage = storageWith({ ...saved, 'chickencare:ui': 'v2' });
    forgetSavedPages(storage);

    assert.deepEqual(Object.keys(storage), ['chickencare:ui']);
});

test('saved pages last as long as the sign-in they were made in', () => {
    const storage = storageWith(saved);
    const left = () => Object.keys(storage).filter((key) => key.startsWith('htmx-history-')).length;

    // The same user, and a page that says nothing (offline, an error), keep them
    forgetOtherSignIns(page({ user: '1' }), storage);
    forgetOtherSignIns(page({ user: '1' }), storage);
    forgetOtherSignIns(page(), storage);
    assert.equal(left(), 2);

    forgetOtherSignIns(page({ user: '2' }), storage);
    assert.equal(left(), 0);

    Object.assign(storage, saved);
    forgetOtherSignIns(page({ signedOut: true }), storage);
    assert.equal(left(), 0);
    assert.equal(storage.getItem('chickencare:user'), null);
});
