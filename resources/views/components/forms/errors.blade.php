{{-- Where a rejected save (422) shows its messages: the form points at it with hx-status:422.
     app.js empties it when the next request starts. --}}
@props(['id'])

<div id="{{ $id }}" data-form-errors {{ $attributes }}></div>
