# Error Handling Strategy

## Error Response Matrix

| Error Type | HTTP Status | Standard Response | HTMX Response |
|-----------|-------------|-------------------|---------------|
| Validation failure | 422 | Redirect back with errors | Message lines beside the form |
| Unauthenticated | 401/302 | Redirect to `/login` | JS redirect to `/login` |
| CSRF mismatch | 419 | Error page | JS redirect to `/login` |
| Unauthorized (policy) | 403 | 403 error page | Toast |
| Not found | 404 | 404 error page | Toast |
| Premium gate | 200 | Redirect with flash | Premium gate partial |
| Server error | 500 | 500 error page | Toast |

## HTMX Error Configuration

htmx 4 swaps error answers into the page unless told otherwise. The app keeps them all out: `htmx.config.noSwap` is `[204, 304, '4xx', '5xx']`, and the `before:swap` handler cancels them so that the address does not change either. Only a form that names an error area gets its messages swapped in.

| Status | What happens |
|---|---|
| 2xx | Swapped into the target |
| 422, form has `hx-status:422` | The messages go into the form's error area. A JSON answer is turned into lines first. |
| 422, page has its own banner | `extractErrors(event)` in a `response:error` handler, or `rejectedMessages()` on `window` (v2) |
| 419, 401, or a redirect that ends on `/login` | To the login page (`isSignedOut()`, in the `before:response` handler) |
| 403, 5xx, and any 422 nobody shows | A toast (`request:failed` event, `components/ui/toast.blade.php`) |

A form with an error area:

```blade
<form hx-post="{{ route('app.customers.store') }}"
      hx-target="#customers-body"
      hx-swap="afterbegin"
      hx-status:422="target:#customer-form-errors swap:innerHTML">
    <x-forms.errors id="customer-form-errors" />
```

`app.js` empties every `<x-forms.errors>` when the next request starts. `HtmxErrorPolicyTest` fails when a v1 form that saves has neither an error area nor a banner.

- Calling `extractErrors()` or `rejectedMessages()` with an event means "this page shows it", so no toast follows. Don't call them just to look.
- `responseOf(evt).ok` is false for a 422, so a form is not reset and does not show "Saved!" when a save is rejected.
- htmx 4 fires `htmx:response:error` for every status from 400 up, before the swap.
- `htmx:error` covers failed sends, timeouts, swap errors and script errors. Only `isNetworkFailure()` may queue a save for resending.

---
