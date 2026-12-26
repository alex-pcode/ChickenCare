// The one place that knows what htmx calls its events and what it puts in them. Scripts and
// views ask here, so the move to htmx 4 is a change to this file and the inline binding names.
//
// The readers take an htmx 2 event (detail.xhr, detail.requestConfig, ...) or an htmx 4 one
// (everything under detail.ctx). Views reach them on window.ChickenCare.htmx.

// Logical name -> the event htmx 2.0.8 fires
export const HTMX_EVENTS = {
    beforeRequest: 'htmx:beforeRequest',
    afterRequest: 'htmx:afterRequest',
    beforeSwap: 'htmx:beforeSwap',
    afterSwap: 'htmx:afterSwap',
    afterSettle: 'htmx:afterSettle',
    configRequest: 'htmx:configRequest',
    responseError: 'htmx:responseError',
    sendError: 'htmx:sendError',
    load: 'htmx:load',
    pushedIntoHistory: 'htmx:pushedIntoHistory',
    historyRestore: 'htmx:historyRestore',
    beforeHistorySave: 'htmx:beforeHistorySave',
};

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
            ok: status !== null && status >= 200 && status < 400,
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

// Swap an error response into the page and don't report it as a failure.
// htmx 4 swaps error responses anyway, so there is nothing to do there.
export function forceSwap(evt) {
    if (evt.detail.ctx) {
        return;
    }

    evt.detail.shouldSwap = true;
    evt.detail.isError = false;
}

export function cancelSwap(evt) {
    if (evt.detail.ctx) {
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
        return !ctx.response && ctx.request?.signal?.reason !== 'timeout';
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

// htmx 2 calls it globalViewTransitions, htmx 4 transitions. Each ignores the other's key.
export function applyHtmxConfig(htmx) {
    // Crossfade/morph between pages on boosted navigation instead of a hard cut,
    // using the browser's View Transitions API (no-op in browsers without support).
    htmx.config.globalViewTransitions = true;
    htmx.config.transitions = true;
}
