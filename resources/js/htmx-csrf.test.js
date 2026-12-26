import assert from 'node:assert/strict';
import test from 'node:test';
import { attachCsrfToken } from './htmx-csrf.js';

const page = (token) => ({
    querySelector: (selector) => (selector === 'meta[name="csrf-token"]' && token !== null
        ? { getAttribute: () => token }
        : null),
});

// Where each version keeps the headers
const events = {
    'htmx 2': (headers) => ({ detail: { headers } }),
    'htmx 4': (headers) => ({ detail: { ctx: { request: { headers } } } }),
};

for (const [version, make] of Object.entries(events)) {
    test(`adds the token and keeps the other headers on ${version}`, () => {
        const headers = { 'HX-Target': 'crm-reports-content' };

        attachCsrfToken(make(headers), page('abc'));

        assert.deepEqual(headers, { 'HX-Target': 'crm-reports-content', 'X-CSRF-TOKEN': 'abc' });
    });
}

test('reads the token again for every request', () => {
    const headers = {};

    attachCsrfToken(events['htmx 2'](headers), page('first'));
    attachCsrfToken(events['htmx 2'](headers), page('second'));

    assert.equal(headers['X-CSRF-TOKEN'], 'second');
});

test('says so loudly when the meta tag is missing', (t) => {
    const error = t.mock.method(console, 'error', () => {});
    const headers = {};

    attachCsrfToken(events['htmx 4'](headers), page(null));

    assert.deepEqual(headers, {});
    assert.equal(error.mock.callCount(), 1);
});
