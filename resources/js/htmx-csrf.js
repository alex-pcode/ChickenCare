import { requestHeaders } from './htmx-adapter.js';

// Sends the CSRF token with every htmx request, wherever the element sits. The meta tag is read
// each time because offline-queue.js rewrites it when it refreshes the session.
export function attachCsrfToken(evt, documentObject = document) {
    const token = documentObject.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

    if (!token) {
        console.error('htmx request sent without a CSRF token: the page has no <meta name="csrf-token"> tag.');

        return;
    }

    // One key only: an element's own hx-headers are already in here
    requestHeaders(evt)['X-CSRF-TOKEN'] = token;
}
