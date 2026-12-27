# Error Handling Strategy

## Error Response Matrix

| Error Type | HTTP Status | Standard Response | HTMX Response |
|-----------|-------------|-------------------|---------------|
| Validation failure | 422 | Redirect back with errors | Re-render form with `@error` |
| Unauthenticated | 401/302 | Redirect to `/login` | `HX-Redirect: /login` |
| CSRF mismatch | 419 | Error page | JS redirect to `/login` |
| Unauthorized (policy) | 403 | 403 error page | Forbidden partial |
| Not found | 404 | 404 error page | Not-found partial |
| Premium gate | 200 | Redirect with flash | Premium gate partial |
| Server error | 500 | 500 error page | Generic error partial |

## HTMX Error Configuration

htmx 4 swaps error answers into the page unless told otherwise. The app keeps only 422 (validation messages) swapping: `applyHtmxConfig()` lists every other 4xx and 5xx in `htmx.config.noSwap`, and the `before:swap` handler cancels them so that the address does not change either.

```javascript
// resources/js/app.js, through the adapter (resources/js/htmx-adapter.js)
onHtmx('beforeSwap', (evt) => {
    const { status } = responseOf(evt);

    if (status === 422) {
        forceSwap(evt);
    } else if (status >= 400) {
        cancelSwap(evt);
    }
});

// 419 session expiry redirects to login
onHtmx('responseError', (evt) => {
    if (responseOf(evt).status === 419) {
        window.location.href = '/login';
    }
});
```

- htmx 4 fires `htmx:response:error` for every status from 400 up, **422 included**, and before the swap. v1 forms, which show the swapped messages, skip 422 in their `response:error` handler. v2 pages that keep a rejected save out of the page use `holdRejected()`.
- `responseOf(evt).ok` is true for a 422 that was swapped in, and false for one that was held back.
- `htmx:error` covers failed sends, timeouts, swap errors and script errors. Only `isNetworkFailure()` may queue a save for resending.

---
