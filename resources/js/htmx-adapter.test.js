import assert from 'node:assert/strict';
import { readdirSync, readFileSync } from 'node:fs';
import test from 'node:test';
import {
    createSubmitGuard,
    HTMX_EVENTS,
    NOT_SWAPPED,
    applyHtmxConfig,
    cancelSwap,
    extractErrors,
    goesToErrorArea,
    isNetworkFailure,
    isSignedOut,
    keepSwapDelay,
    onHtmx,
    prepareErrorArea,
    rejectedMessages,
    requestHeaders,
    requestOf,
    resetForm,
    responseOf,
    unshownFailure,
} from './htmx-adapter.js';

// The two shapes, as htmx 2.0.8 and 4.0.2 build them
function htmx2({ xhr, config = {}, ...detail } = {}, type = 'htmx:afterRequest') {
    return { type, detail: { xhr, requestConfig: config, ...detail } };
}

function htmx4(ctx = {}, type = 'htmx:after:request') {
    const event = new Event(type, { cancelable: true });
    Object.defineProperty(event, 'detail', { value: { ctx } });

    return event;
}

const xhr = (status, body = '', headers = {}) => ({
    status,
    responseText: body,
    getResponseHeader: (name) => headers[name] ?? null,
});

const response = (status, headers = {}) => ({ status, headers: new Headers(headers) });

test('every logical event maps to an htmx 4 name, and onHtmx listens for it', () => {
    const target = new EventTarget();

    for (const [logical, name] of Object.entries(HTMX_EVENTS)) {
        let calls = 0;
        onHtmx(logical, () => calls++, target);
        target.dispatchEvent(new Event(name));

        assert.equal(calls, 1, logical);
        assert.ok(name.startsWith('htmx:'), name);
    }
});

test('onHtmx fails loudly on an unknown logical name', () => {
    for (const name of ['beforeRequets', 'htmx:beforeRequest', 'toString']) {
        assert.throws(() => onHtmx(name, () => {}, new EventTarget()), /Unknown htmx event/);
    }
});

test('requestOf reads an htmx 2 event', () => {
    const element = {};
    const target = {};
    const event = htmx2({
        elt: target,
        target,
        config: { elt: element, verb: 'post', path: '/app/eggs', boosted: true },
    });

    assert.deepEqual(requestOf(event), { element, target, verb: 'post', path: '/app/eggs', boosted: true });
});

test('requestOf reads an htmx 4 event and lower-cases the verb', () => {
    const element = {};
    const target = {};
    const event = htmx4({
        sourceElement: element,
        target,
        request: { method: 'PATCH', action: '/app/eggs/1', headers: { 'HX-Boosted': 'true' } },
    });

    assert.deepEqual(requestOf(event), { element, target, verb: 'patch', path: '/app/eggs/1', boosted: true });
});

test('requestOf resolves the selector string an htmx 4 retargeted request holds', () => {
    const errors = {};
    const ownerDocument = { querySelector: (selector) => (selector === '#egg-form-errors' ? errors : null) };
    const at = (target) => requestOf(htmx4({ sourceElement: { ownerDocument }, target })).target;

    assert.equal(at('#egg-form-errors'), errors);
    assert.equal(at('#gone'), null);
});

test('requestOf gives nulls when the event says nothing about a request', () => {
    const nothing = { element: null, target: null, verb: null, path: null, boosted: false };

    assert.deepEqual(requestOf({ detail: {} }), nothing);
    assert.deepEqual(requestOf(htmx4({})), nothing);
});

test('responseOf reads an htmx 2 event', () => {
    const result = responseOf(htmx2({
        successful: true,
        xhr: xhr(200, '<tr></tr>', { 'Content-Type': 'text/html' }),
    }));

    assert.equal(result.status, 200);
    assert.equal(result.ok, true);
    assert.equal(result.text, '<tr></tr>');
    assert.equal(result.header('Content-Type'), 'text/html');
    assert.equal(result.header('HX-Trigger'), null);
});

test('responseOf reads an htmx 4 event and works ok out from the status', () => {
    const at = (status) => responseOf(htmx4({ response: response(status, { 'Content-Type': 'text/html' }), text: 'body' }));

    assert.equal(at(200).status, 200);
    assert.equal(at(200).text, 'body');
    assert.equal(at(200).header('Content-Type'), 'text/html');
    assert.equal(at(200).header('HX-Trigger'), null);
    assert.deepEqual([200, 204, 302, 422, 500].map((status) => at(status).ok), [true, true, true, false, false]);
});

test('responseOf gives a null status, never undefined, without a response', () => {
    for (const event of [htmx2({ xhr: xhr(0) }), htmx2({}), htmx4({})]) {
        const result = responseOf(event);

        assert.equal(result.status, null);
        assert.equal(result.ok, false);
        assert.equal(result.text, '');
        assert.equal(result.header('Content-Type'), null);
    }
});

// Story 7 fixes this; until then a v1 form can clear itself on a rejected save
test('cancelSwap prevents the default on htmx 4', () => {
    const cancelled = htmx4({ response: response(422) }, 'htmx:before:swap');
    cancelSwap(cancelled);
    assert.equal(cancelled.defaultPrevented, true);
    assert.equal(responseOf(cancelled).ok, false);
});

test('a sign-in that has ended is never a successful answer', (t) => {
    globalThis.document = { querySelector: () => ({}) };
    t.after(() => delete globalThis.document);
    const make = (status, raw = {}) => htmx4({ response: { ...response(status), raw } });
    const login = { redirected: true, url: 'https://example.test/login' };

    for (const evt of [make(419), make(401), make(200, login), make(405, login)]) {
        assert.equal(isSignedOut(evt), true);
        assert.equal(responseOf(evt).ok, false);
        assert.equal(unshownFailure(evt), null);
    }

    assert.equal(isSignedOut(make(200, { redirected: true, url: 'https://example.test/app' })), false);
    assert.equal(isSignedOut(make(200)), false);
    assert.equal(isSignedOut(htmx4({})), false);

    // A wrong password on the login page itself also ends on /login
    const loginPage = { querySelector: () => null };
    assert.equal(isSignedOut(make(200, login), loginPage), false);
    assert.equal(isSignedOut(make(401), loginPage), false);
    assert.equal(isSignedOut(make(419), loginPage), true);
});

test('requestHeaders returns the live headers in both shapes', () => {
    const headers = {};

    requestHeaders(htmx2({ headers }, 'htmx:configRequest'))['X-One'] = '1';
    requestHeaders(htmx4({ request: { headers } }, 'htmx:config:request'))['X-Two'] = '2';

    assert.deepEqual(headers, { 'X-One': '1', 'X-Two': '2' });
});

test('isNetworkFailure tells a failed send from a timeout and a swap error on htmx 2', () => {
    assert.equal(isNetworkFailure(htmx2({ xhr: xhr(0) }, 'htmx:sendError')), true);
    assert.equal(isNetworkFailure(htmx2({ xhr: xhr(0) }, 'htmx:timeout')), false);
    assert.equal(isNetworkFailure(htmx2({ xhr: xhr(200) }, 'htmx:swapError')), false);
});

test('isNetworkFailure tells them apart on htmx 4', () => {
    const error = (ctx, thrown = new TypeError('Failed to fetch')) => {
        const event = new Event('htmx:error');
        Object.defineProperty(event, 'detail', { value: { ctx, error: thrown } });

        return isNetworkFailure(event);
    };
    const signal = (reason) => ({ signal: { reason } });

    assert.equal(error({ request: signal(undefined) }), true);
    assert.equal(error({ request: signal('timeout') }), false);
    assert.equal(error({ request: signal(undefined), response: response(200) }), false);
    // fetch() fails with a TypeError; anything else was thrown before the request left
    assert.equal(error({ request: signal(undefined) }, new SyntaxError('bad selector')), false);
    // Script and trigger errors carry no ctx
    assert.equal(isNetworkFailure({ type: 'htmx:error', detail: { error: new Error('x') } }), false);
});

// Node has no DOM: one message per line of the body stands in for the .form-error elements
function withLines(t) {
    globalThis.DOMParser = class {
        parseFromString(html) {
            return { querySelectorAll: () => html.split('\n').filter(Boolean).map((textContent) => ({ textContent })) };
        }
    };
    t.after(() => delete globalThis.DOMParser);
}

test('extractErrors takes an XHR or an event of either shape', () => {
    const body = JSON.stringify({ errors: { count: ['Too many.'], date: ['Required.'] } });
    const headers = { 'Content-Type': 'application/json' };
    const expected = ['Too many.', 'Required.'];

    assert.deepEqual(extractErrors(xhr(422, body, headers)), expected);
    assert.deepEqual(extractErrors(htmx2({ xhr: xhr(422, body, headers) })), expected);
    assert.deepEqual(extractErrors(htmx4({ response: response(422, headers), text: body })), expected);
});

test('extractErrors reads the lines of an HTML answer', (t) => {
    withLines(t);

    assert.deepEqual(extractErrors(htmx4({ response: response(422), text: 'One\nTwo' })), ['One', 'Two']);
});

test('extractErrors falls back to the message, then to a general one', (t) => {
    withLines(t);
    const headers = { 'Content-Type': 'application/json' };
    const fallback = ['An unexpected error occurred.'];

    assert.deepEqual(extractErrors(xhr(403, '{"message":"Not yours."}', headers)), ['Not yours.']);
    assert.deepEqual(extractErrors(xhr(500, '{', headers)), fallback);
    assert.deepEqual(extractErrors(xhr(500, '')), fallback);
    assert.deepEqual(extractErrors(htmx4({})), fallback);
    assert.deepEqual(extractErrors(undefined), fallback);
});

test('rejectedMessages returns the messages of its own 422 only', (t) => {
    withLines(t);
    const element = {};
    const make = (status) => htmx4({ sourceElement: element, response: response(status), text: 'One\nTwo' }, 'htmx:response:error');

    assert.deepEqual(rejectedMessages(make(422), (request) => request.element === element), ['One', 'Two']);
    assert.equal(rejectedMessages(make(422), () => false), null);
    assert.equal(rejectedMessages(make(500), () => true), null);
});

test('only a 422 of a form that names an error area goes there', () => {
    const element = (names) => ({ hasAttribute: (name) => names.includes(name) });
    const goes = (names, status) => goesToErrorArea(htmx4({ sourceElement: element(names), response: response(status) }));

    assert.equal(goes(['hx-status:422'], 422), true);
    assert.equal(goes([], 422), false);
    assert.equal(goes(['hx-status:422'], 500), false);
    assert.equal(goes(['hx-status:422'], 200), false);
});

test('a JSON answer becomes lines of text for the error area, an HTML one is left alone', (t) => {
    withLines(t);
    const made = [];
    globalThis.document = {
        createElement: () => {
            const node = { attributes: {}, children: [], setAttribute(name, value) { this.attributes[name] = value; }, append(child) { this.children.push(child); }, outerHTML: 'AREA' };
            made.push(node);

            return node;
        },
    };
    t.after(() => delete globalThis.document);

    const html = htmx4({ response: response(422), text: 'One' });
    prepareErrorArea(html);
    assert.equal(html.detail.ctx.text, 'One');

    const json = htmx4({ response: response(422, { 'Content-Type': 'application/json' }), text: '{"errors":{"a":["<b>One</b>"]}}' });
    prepareErrorArea(json);
    assert.equal(json.detail.ctx.text, 'AREA');
    assert.deepEqual(made[0].attributes, { role: 'alert', 'aria-live': 'assertive' });
    // As text, so that nothing in a message can become markup
    assert.equal(made[1].textContent, '<b>One</b>');
});

test('a failure that no page shows is reported, once shown it is not', (t) => {
    withLines(t);
    const failure = (status, text = '') => unshownFailure(htmx4({ response: response(status), text }));

    assert.deepEqual(failure(500), { status: 500, message: null });
    assert.deepEqual(failure(403), { status: 403, message: null });
    assert.deepEqual(failure(422, 'One\nTwo'), { status: 422, message: 'One Two' });
    // 419 goes to the login page
    for (const status of [200, 204, 419]) assert.equal(failure(status), null);
    assert.equal(unshownFailure(htmx4({})), null);

    const shown = htmx4({ response: response(500) });
    extractErrors(shown);
    assert.equal(unshownFailure(shown), null);
});

test('resetForm resets the form that made the request, else the one the event is on', () => {
    let resets = 0;
    const form = { tagName: 'FORM', reset: () => resets++ };

    resetForm(htmx2({ config: { elt: form } }));
    resetForm(htmx4({ sourceElement: form }));
    resetForm({ target: form, detail: {} });
    resetForm({ target: {}, detail: {} });

    assert.equal(resets, 3);
});

test('applyHtmxConfig keeps htmx 4 to what htmx 2 did', () => {
    const htmx = { config: {} };
    applyHtmxConfig(htmx);

    assert.deepEqual(htmx.config, { transitions: true, defaultTimeout: 0, noSwap: NOT_SWAPPED });
});

test('every error answer stays out of the page unless its form says otherwise', () => {
    // How htmx 4 matches: the status, then "40x", then "4xx"
    const kept = (status) => [`${status}`, `${`${status}`.slice(0, 2)}x`, `${`${status}`[0]}xx`]
        .some((pattern) => NOT_SWAPPED.map(String).includes(pattern));

    for (let status = 400; status < 600; status++) {
        assert.equal(kept(status), true, `${status}`);
    }

    assert.equal(kept(200), false);
    assert.equal(kept(204), true);
});

test('keepSwapDelay turns the view transition off for a delayed swap only', () => {
    const transitionAfter = (swap) => {
        const ctx = { swap, transition: true };
        const event = htmx4(ctx, 'htmx:config:request');
        keepSwapDelay(event);

        return ctx.transition;
    };

    assert.equal(transitionAfter('outerHTML swap:500ms'), false);
    assert.equal(transitionAfter('outerHTML'), true);
    assert.equal(transitionAfter('innerHTML scroll:top'), true);
    assert.equal(transitionAfter(undefined), true);
});

// The matching guard for the views is tests/Feature/HtmxAdapterGuardTest.php
test('no script outside the adapter names an htmx event or reads its details', () => {
    const forbidden = /htmx:[a-z]|detail\??\.(xhr|successful|elt|target|pathInfo)\b|requestConfig|shouldSwap/i;
    const offenders = readdirSync(new URL('.', import.meta.url), { recursive: true })
        .filter((file) => file.endsWith('.js') && !file.endsWith('.test.js') && file !== 'htmx-adapter.js')
        .filter((file) => forbidden.test(readFileSync(new URL(file.replaceAll('\\', '/'), import.meta.url), 'utf8')));

    assert.deepEqual(offenders, []);
});

test('a view transition counts as done once the page has changed, not when the fade ends', async () => {
    const updated = Promise.resolve('updated');
    const faded = new Promise(() => {});
    const documentObject = { startViewTransition: () => ({ ready: updated, updateCallbackDone: updated, finished: faded }) };
    applyHtmxConfig({ config: {} }, documentObject);

    assert.equal(await documentObject.startViewTransition(() => {}).finished, 'updated');
});

test('a form cannot be submitted again while it is being saved', () => {
    const guard = createSubmitGuard();
    const form = { tagName: 'FORM' };
    const event = (element, method) => ({
        prevented: false,
        preventDefault() { this.prevented = true; },
        detail: { ctx: { sourceElement: element, request: { method } } },
    });

    assert.equal(guard.drop(event(form, 'POST')), false);
    guard.started(event(form, 'POST'));

    const second = event(form, 'POST');
    assert.equal(guard.drop(second), true);
    assert.equal(second.prevented, true);

    guard.finished(event(form, 'POST'));
    assert.equal(guard.drop(event(form, 'POST')), false);

    // Reads and bare buttons are left to htmx
    for (const [element, method] of [[form, 'GET'], [{ tagName: 'BUTTON' }, 'PATCH']]) {
        guard.started(event(element, method));
        assert.equal(guard.drop(event(element, method)), false);
    }
});
