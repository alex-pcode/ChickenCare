// Characterizes public/sw.js: what it does today, not what it should do.
// The worker is loaded as it ships, into a VM context with stubbed browser globals.
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import vm from 'node:vm';

const ORIGIN = 'https://example.test';
const SOURCE = readFileSync(new URL('../../public/sw.js', import.meta.url), 'utf8');

/**
 * Top-level functions of the worker become properties of the returned context,
 * so a test can call them, or replace one that another calls.
 */
function loadWorker(overrides = {}) {
    const listeners = {};
    const stored = new Map();
    const cache = {
        match: async (key) => stored.get(typeof key === 'string' ? key : key.url)?.clone(),
        put: async (key, response) => {
            stored.set(typeof key === 'string' ? key : key.url, response);
        },
    };

    const context = vm.createContext({
        self: {
            addEventListener: (type, listener) => {
                listeners[type] = listener;
            },
            location: { origin: ORIGIN },
            navigator: { language: 'en-US' },
            clients: { matchAll: async () => [] },
            setTimeout,
            clearTimeout,
        },
        caches: { open: async () => cache },
        fetch: async () => {
            throw new TypeError('Unexpected fetch.');
        },
        Headers,
        Request,
        Response,
        URL,
        URLSearchParams,
        ...overrides,
    });

    vm.runInContext(SOURCE, context);

    return { sw: context, listeners, stored };
}

function fakeRequest(path, { headers = {}, mode = 'cors', method = 'GET' } = {}) {
    return { url: new URL(path, ORIGIN).toString(), method, mode, headers: new Headers(headers) };
}

function html(body, init = {}) {
    return new Response(body, {
        status: 200,
        ...init,
        headers: { 'Content-Type': 'text/html; charset=utf-8', ...init.headers },
    });
}

function redirected(response, url = `${ORIGIN}/login`) {
    Object.defineProperty(response, 'redirected', { value: true });
    Object.defineProperty(response, 'url', { value: url });

    return response;
}

// Request classification

const classificationCases = [
    {
        name: 'HX-Request only, Accept */* (what htmx sends)',
        path: '/app/eggs',
        options: { headers: { 'HX-Request': 'true', Accept: '*/*' } },
        fragment: true,
        appHtml: false,
    },
    {
        name: 'HX-Request only, Accept text/html',
        path: '/app/eggs',
        options: { headers: { 'HX-Request': 'true', Accept: 'text/html' } },
        fragment: true,
        appHtml: true,
    },
    {
        name: 'boosted navigation',
        path: '/app/eggs',
        options: { headers: { 'HX-Request': 'true', 'HX-Boosted': 'true' } },
        fragment: false,
        appHtml: true,
    },
    {
        name: 'navigate mode without htmx headers',
        path: '/app/eggs',
        options: { mode: 'navigate' },
        fragment: false,
        appHtml: true,
    },
    {
        name: 'Accept text/html without htmx headers',
        path: '/app/eggs',
        options: { headers: { Accept: 'text/html' } },
        fragment: false,
        appHtml: true,
    },
    {
        name: 'history restore (Back)',
        path: '/app/eggs',
        options: { headers: { 'HX-Request': 'true', 'HX-History-Restore-Request': 'true' } },
        fragment: false,
        appHtml: true,
    },
    {
        name: 'no htmx headers, no Accept',
        path: '/app/eggs',
        options: {},
        fragment: false,
        appHtml: false,
    },
];

for (const { name, path, options, fragment, appHtml } of classificationCases) {
    test(`classifies ${name}`, () => {
        const { sw } = loadWorker();
        const request = fakeRequest(path, options);

        assert.equal(sw.isHtmxFragmentRequest(request), fragment);
        assert.equal(sw.isAppHtmlRequest(request, new URL(request.url)), appHtml);
    });
}

test('nothing outside /app counts as app HTML, whatever the headers', () => {
    const { sw } = loadWorker();

    for (const { options } of classificationCases) {
        const request = fakeRequest('/login', options);

        assert.equal(sw.isAppHtmlRequest(request, new URL(request.url)), false);
    }
});

test('the /app check is a plain prefix match', () => {
    const { sw } = loadWorker();
    const request = fakeRequest('/application', { mode: 'navigate' });

    assert.equal(sw.isAppHtmlRequest(request, new URL(request.url)), true);
});

// Which handler the fetch listener picks

function dispatchFetch(request) {
    const { sw, listeners } = loadWorker({ fetch: () => 'network' });

    sw.handleImmutableAssetRequest = () => 'asset';
    sw.handleHtmxFragmentRequest = () => 'fragment';
    sw.handleAppHtmlRequest = () => 'app-html';

    let answer = 'untouched';
    listeners.fetch({
        request,
        respondWith: (value) => {
            answer = value;
        },
    });

    return answer;
}

const routingCases = [
    ['a write', fakeRequest('/app/eggs', { method: 'POST', headers: { 'HX-Request': 'true' } }), 'untouched'],
    ['another origin', fakeRequest('https://cdn.example.com/app', { mode: 'navigate' }), 'untouched'],
    ['a built asset', fakeRequest('/build/assets/app-abc.js'), 'asset'],
    ['a JSON request, even from htmx', fakeRequest('/app/eggs', { headers: { 'HX-Request': 'true', Accept: 'application/json' } }), 'network'],
    ['an htmx fragment', fakeRequest('/app/eggs', { headers: { 'HX-Request': 'true' } }), 'fragment'],
    ['a boosted navigation', fakeRequest('/app/eggs', { headers: { 'HX-Request': 'true', 'HX-Boosted': 'true' } }), 'app-html'],
    ['Back', fakeRequest('/app/eggs', { headers: { 'HX-Request': 'true', 'HX-History-Restore-Request': 'true' } }), 'app-html'],
    ['a page outside /app', fakeRequest('/login', { mode: 'navigate' }), 'untouched'],
];

for (const [name, request, expected] of routingCases) {
    test(`fetch listener: ${name} -> ${expected}`, () => {
        assert.equal(dispatchFetch(request), expected);
    });
}

// Saved pages and sign-out

for (const [name, request, forgets] of [
    ['signing out', fakeRequest('/logout', { method: 'POST' }), true],
    ['another write', fakeRequest('/app/eggs', { method: 'POST' }), false],
    ['a page called logout', fakeRequest('/logout'), false],
    ['another site', { ...fakeRequest('/logout', { method: 'POST' }), url: 'https://cdn.example.com/logout' }, false],
]) {
    test(`${name} ${forgets ? 'forgets' : 'keeps'} the saved pages`, async () => {
        const deleted = [];
        const { listeners } = loadWorker({ caches: { delete: async (cache) => deleted.push(cache) } });
        const pending = [];

        listeners.fetch({
            request,
            respondWith: () => assert.fail('The browser should answer this itself.'),
            waitUntil: (promise) => pending.push(promise),
        });
        await Promise.all(pending);

        assert.equal(deleted.length, forgets ? 1 : 0);
        assert.ok(deleted.every((cache) => cache.startsWith('chickencare-sw-html-')));
    });
}

// What the handlers answer

test('an htmx fragment request answers with a 200 warning fragment when offline', async () => {
    const { sw } = loadWorker();

    const response = await sw.handleHtmxFragmentRequest(fakeRequest('/app/eggs'));

    assert.equal(response.status, 200);
    assert.equal(response.headers.get('X-ChickenCare-Offline'), 'true');
    assert.match(await response.text(), /data-offline-fragment="true"/);
});

test('Back while offline gets the page saved by an earlier boosted visit', async () => {
    let online = true;
    const { sw } = loadWorker({
        fetch: async () => {
            if (!online) {
                throw new TypeError('offline');
            }

            return html('<html>saved eggs</html>');
        },
    });

    await sw.handleAppHtmlRequest(fakeRequest('/app/eggs', { headers: { 'HX-Request': 'true', 'HX-Boosted': 'true' } }));
    online = false;
    const response = await sw.handleAppHtmlRequest(
        fakeRequest('/app/eggs', { headers: { 'HX-Request': 'true', 'HX-History-Restore-Request': 'true' } }),
    );

    assert.equal(await response.text(), '<html>saved eggs</html>');
});

test('with nothing saved, an offline app request gets the precached offline page', async () => {
    const { sw, stored } = loadWorker();
    stored.set('/offline', html('offline page'));

    const response = await sw.handleAppHtmlRequest(fakeRequest('/app/eggs', { mode: 'navigate' }));

    assert.equal(await response.text(), 'offline page');
});

test('only a successful, unredirected, same-path HTML response is saved', () => {
    const { sw } = loadWorker();
    const request = fakeRequest('/app/eggs');

    assert.equal(sw.shouldPersistHtmlFallback(request, html('ok')), true);
    assert.equal(sw.shouldPersistHtmlFallback(request, html('no', { status: 500 })), false);
    assert.equal(sw.shouldPersistHtmlFallback(request, redirected(html('login'))), false);

    const elsewhere = html('login');
    Object.defineProperty(elsewhere, 'url', { value: `${ORIGIN}/login` });
    assert.equal(sw.shouldPersistHtmlFallback(request, elsewhere), false);
    assert.equal(sw.shouldPersistHtmlFallback(request, new Response('{}', { headers: { 'Content-Type': 'application/json' } })), false);
});

// Replay outcomes

const outcomeCases = [
    ['200 HTML fragment', () => html('<tr><td>12</td></tr>'), 'success', null],
    ['200 JSON', () => new Response('{}', { headers: { 'Content-Type': 'application/json' } }), 'success', null],
    ['200 JSON with HX-Retarget', () => new Response('{}', { headers: { 'Content-Type': 'application/json', 'HX-Retarget': '#x' } }), 'success', null],
    ['419', () => html('expired', { status: 419 }), 'refresh', /could not refresh your session/],
    ['422', () => html('invalid', { status: 422 }), 'failed', /^HTTP 422$/],
    ['422 with HX-Retarget', () => html('invalid', { status: 422, headers: { 'HX-Retarget': '#x' } }), 'failed', /^HTTP 422$/],
    ['500', () => html('boom', { status: 500 }), 'retry', /^HTTP 500$/],
    ['200 after a redirect', () => redirected(html('<tr></tr>')), 'failed', /session expired/],
    ['200 HTML with HX-Retarget', () => html('<div></div>', { headers: { 'HX-Retarget': '#form' } }), 'failed', /manual review/],
    ['200 HTML with HX-Reswap', () => html('<div></div>', { headers: { 'HX-Reswap': 'none' } }), 'failed', /manual review/],
    ['200 full HTML document', () => html('<!DOCTYPE html>\n<HTML lang="en"><body></body></HTML>'), 'failed', /session expired/],
];

for (const [name, makeResponse, type, reason] of outcomeCases) {
    test(`replay outcome for ${name} is ${type}`, async () => {
        const { sw } = loadWorker();

        const outcome = await sw.classifyQueuedReplayResponse(makeResponse());

        assert.equal(outcome.type, type);

        if (reason) {
            assert.match(outcome.reason, reason);
        } else {
            assert.equal(outcome.reason, undefined);
        }
    });
}

// CSRF token of a replayed write

/**
 * What offline-queue.js stores: the body's hx-headers and the form's _token, both from queue time.
 */
function queuedItem() {
    return {
        id: 'item-1',
        method: 'POST',
        url: `${ORIGIN}/app/eggs`,
        headers: { 'X-CSRF-TOKEN': 'inherited-token', 'HX-Request': 'true' },
        fields: [['_token', 'inherited-token'], ['count', '12']],
        attemptCount: 0,
    };
}

test('the request body takes its _token from the argument, not from the stored fields', () => {
    const { sw } = loadWorker();

    const body = sw.buildQueuedRequestBody(queuedItem().fields, 'argument-token');

    assert.deepEqual(body.getAll('_token'), ['argument-token']);
    assert.equal(body.get('count'), '12');
});

test('a replayed write carries the freshly fetched token, not the inherited hx-headers one', async () => {
    const sent = [];
    const completed = [];
    let tokens = 0;
    let posts = 0;
    const { sw } = loadWorker({
        fetch: async (url, options) => {
            if (url === '/csrf-token') {
                tokens += 1;

                return new Response(JSON.stringify({ token: `fresh-token-${tokens}` }), {
                    headers: { 'Content-Type': 'application/json' },
                });
            }

            sent.push(options);
            posts += 1;

            return posts === 1 ? html('expired', { status: 419 }) : html('<tr></tr>');
        },
    });
    sw.completeQueuedItem = async (id) => completed.push(id);

    assert.equal(await sw.replayQueuedItem(queuedItem()), true);

    assert.deepEqual(
        sent.map((options) => [options.headers['X-CSRF-TOKEN'], options.body.get('_token')]),
        [['fresh-token-1', 'fresh-token-1'], ['fresh-token-2', 'fresh-token-2']],
    );
    assert.deepEqual(sent.map((options) => options.headers['X-Offline-Save-Id']), ['item-1', 'item-1']);
    assert.deepEqual(completed, ['item-1']);
});
