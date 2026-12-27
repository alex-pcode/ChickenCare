// The one place that knows what htmx calls its events and what it puts in them. Scripts and
// views ask here, so the move to htmx 4 is a change to this file and the inline binding names.
//
// The readers take an htmx 2 event (detail.xhr, detail.requestConfig, ...) or an htmx 4 one
// (everything under detail.ctx). Views reach them on window.ChickenCare.htmx.

// Logical name -> the event htmx 4 fires
export const HTMX_EVENTS = {
    beforeRequest: 'htmx:before:request',
    // Not htmx:after:request: that one comes before the swap, and not at all when the send fails.
    // htmx 2's afterRequest came for every outcome.
    afterRequest: 'htmx:finally:request',
    beforeSwap: 'htmx:before:swap',
    afterSwap: 'htmx:after:swap',
    // htmx:after:settle no longer says which request it belongs to
    afterSettle: 'htmx:after:swap',
    configRequest: 'htmx:config:request',
    responseError: 'htmx:response:error',
    // htmx 4 puts timeouts and swap and script errors here too: see isNetworkFailure()
    sendError: 'htmx:error',
    load: 'htmx:after:process',
    pushedIntoHistory: 'htmx:after:history:push',
    // From the hx-history-cache extension, see history-cache.js
    beforeHistorySave: 'htmx:history:cache:before:save',
    historyCacheHit: 'htmx:history:cache:hit',
    beforeHistoryRestore: 'htmx:history:cache:before:restore',
    afterHistoryRestore: 'htmx:history:cache:after:restore',
};

// htmx 2's answers, which htmx 4 would swap in by default. Everything from 400 up except 422.
export const NOT_SWAPPED = [204, 304, '40x', '41x', 420, 421, 423, 424, 425, 426, 427, 428, 429, '43x', '44x', '45x', '46x', '47x', '48x', '49x', '5xx'];

export function onHtmx(logicalName, handler, target = document) {
    if (!Object.hasOwn(HTMX_EVENTS, logicalName)) {
        throw new Error(`Unknown htmx event: ${logicalName}`);
    }

    target.addEventListener(HTMX_EVENTS[logicalName], handler);
}

// After HX-Retarget, htmx 4 holds the selector from the header instead of an element
function toElement(target, source) {
    if (typeof target !== 'string') {
        return target ?? null;
    }

    try {
        return (source?.ownerDocument ?? document).querySelector(target);
    } catch {
        return null;
    }
}

export function requestOf(evt) {
    const detail = evt?.detail ?? {};
    const { ctx } = detail;

    if (ctx) {
        return {
            element: ctx.sourceElement ?? null,
            target: toElement(ctx.target, ctx.sourceElement),
            verb: ctx.request?.method?.toLowerCase() ?? null,
            path: ctx.request?.action ?? null,
            boosted: ctx.request?.headers?.['HX-Boosted'] === 'true',
        };
    }

    const config = detail.requestConfig;

    return {
        // detail.elt is whatever the event fired on, which is not always what made the request
        element: config?.elt ?? detail.elt ?? null,
        target: detail.target ?? config?.target ?? null,
        verb: config?.verb?.toLowerCase() ?? null,
        path: config?.path || detail.pathInfo?.requestPath || null,
        boosted: Boolean(config?.boosted),
    };
}

export function responseOf(evt) {
    const detail = evt?.detail ?? {};
    const { ctx, xhr } = detail;

    if (ctx) {
        const status = ctx.response?.status ?? null;

        return {
            status,
            // As on htmx 2, a 422 that was forced to swap counts as successful (see forceSwap)
            ok: status !== null && ((status >= 200 && status < 400) || ctx.forcedSwap === true),
            text: ctx.text ?? '',
            header: (name) => ctx.response?.headers.get(name) ?? null,
        };
    }

    return {
        // An XHR that got no answer has status 0
        status: xhr?.status || null,
        // htmx's own verdict: true for a 422 that was forced to swap (see forceSwap)
        ok: detail.successful === true,
        text: xhr?.responseText ?? '',
        header: (name) => xhr?.getResponseHeader?.(name) ?? null,
    };
}

export function requestHeaders(evt) {
    const detail = evt?.detail ?? {};

    return (detail.ctx ? detail.ctx.request?.headers : detail.headers ?? detail.requestConfig?.headers) ?? null;
}

// Swap an error response into the page and report it as successful.
// htmx 4 swaps a 422 by itself, so there it is only the verdict.
export function forceSwap(evt) {
    if (evt.detail.ctx) {
        evt.detail.ctx.forcedSwap = true;
        return;
    }

    evt.detail.shouldSwap = true;
    evt.detail.isError = false;
}

export function cancelSwap(evt) {
    if (evt.detail.ctx) {
        evt.detail.ctx.forcedSwap = false;
        evt.preventDefault();
        return;
    }

    evt.detail.shouldSwap = false;
    evt.detail.isError = true;
}

// The request never got an answer. A timeout doesn't count: the server may have the request,
// and sending it again would save it twice.
export function isNetworkFailure(evt) {
    const detail = evt?.detail ?? {};
    const { ctx } = detail;

    if (ctx) {
        // fetch() fails with a TypeError. Anything else went wrong before the request left.
        return !ctx.response && ctx.request?.signal?.reason !== 'timeout' && detail.error instanceof TypeError;
    }

    return detail.xhr?.status === 0 && evt.type !== 'htmx:timeout';
}

// The messages of a rejected save that came back as HTML
export function formErrors(evt) {
    const page = new DOMParser().parseFromString(responseOf(evt).text, 'text/html');

    return [...page.querySelectorAll('.form-error')].map((line) => line.textContent);
}

// For a beforeSwap listener on window (so that it has the last word over forceSwap): keeps a
// rejected save that isMine out of the page and returns its messages. Otherwise null.
export function holdRejected(evt, isMine) {
    if (responseOf(evt).status !== 422 || !isMine(requestOf(evt))) {
        return null;
    }

    cancelSwap(evt);

    return formErrors(evt);
}

// The messages of a failed save that answered with JSON. Takes the htmx event or an XHR.
export function extractErrors(source) {
    const fallback = ['An unexpected error occurred.'];

    if (!source) {
        return fallback;
    }

    const response = responseOf(source.detail ? source : { detail: { xhr: source } });

    if ((response.header('Content-Type') ?? '').includes('application/json')) {
        try {
            const payload = JSON.parse(response.text || '{}');
            const validationErrors = Object.values(payload.errors ?? {}).flat().filter(Boolean);

            if (validationErrors.length > 0) {
                return validationErrors;
            }

            if (typeof payload.message === 'string' && payload.message.trim() !== '') {
                return [payload.message];
            }
        } catch {
            // Fall back to the generic message below.
        }
    }

    return fallback;
}

export function resetForm(event) {
    const form = [requestOf(event).element, event.target].find((element) => element?.tagName === 'FORM');

    form?.reset();
}

// A swap delay (a deleted row fading out) is skipped by htmx 4 when the swap is a view
// transition, so those requests swap without one.
export function keepSwapDelay(evt) {
    const ctx = evt.detail?.ctx;

    if (ctx && /\bswap:/.test(ctx.swap ?? '')) {
        ctx.transition = false;
    }
}

// htmx 4 waits for the crossfade to end before it reports a swap: what follows one (closing a
// dialog, toasts, "Saved!") would come a quarter of a second later than on htmx 2, which went on
// as soon as the page had changed. htmx starts its transitions with no hook to say so.
function reportSwapsBeforeCrossfadeEnds(documentObject) {
    const start = documentObject?.startViewTransition?.bind(documentObject);

    if (!start) {
        return;
    }

    documentObject.startViewTransition = (update) => {
        const transition = start(update);
        // A crossfade cut short by the next one is nothing to report
        transition.ready.catch(() => {});
        transition.finished.catch(() => {});

        return {
            ready: transition.ready,
            updateCallbackDone: transition.updateCallbackDone,
            finished: transition.updateCallbackDone,
            skipTransition: () => transition.skipTransition(),
        };
    };
}

export function applyHtmxConfig(htmx, documentObject = globalThis.document) {
    // Crossfade/morph between pages on boosted navigation instead of a hard cut,
    // using the browser's View Transitions API (no-op in browsers without support).
    htmx.config.transitions = true;
    // htmx 2 had no timeout; htmx 4 gives up after 60 seconds unless told otherwise
    htmx.config.defaultTimeout = 0;
    htmx.config.noSwap = [...NOT_SWAPPED];
    reportSwapsBeforeCrossfadeEnds(documentObject);
}

/**
 * htmx 4 queues a second submit with the values the form had then, and sends it after the first.
 * htmx 2 read the form again at that point, so one that had been reset was not sent twice. A form
 * can't be submitted again while it is being saved.
 */
export function createSubmitGuard() {
    const saving = new WeakSet();
    const savingForm = (evt) => {
        const { element, verb } = requestOf(evt);

        return element?.tagName === 'FORM' && verb !== 'get' ? element : null;
    };

    return {
        drop(evt) {
            const form = savingForm(evt);

            if (!form || !saving.has(form)) return false;

            evt.preventDefault();

            return true;
        },
        started(evt) {
            const form = savingForm(evt);

            if (form) saving.add(form);
        },
        finished(evt) {
            const form = savingForm(evt);

            if (form) saving.delete(form);
        },
    };
}
