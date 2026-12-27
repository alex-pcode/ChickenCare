@props([
    'label' => 'Save',
    'variant' => 'primary',
    'savingLabel' => 'Saving…',
    'savedLabel' => 'Saved!',
    'loading' => false,
])

@if ($loading)
    <x-ui.skel block="button" />
@else
<button type="submit"
    x-data="{ submitting: false, success: false }"
    x-init="
        const form = $el.closest('form');
        if (!form) return;
        const isHtmx = ['hx-post','hx-get','hx-put','hx-patch','hx-delete'].some(a => form.hasAttribute(a));
        form.addEventListener('htmx:before:request', () => { submitting = true; success = false; });
        form.addEventListener('htmx:finally:request', (e) => {
            submitting = false;
            if (window.ChickenCare.htmx.responseOf(e).ok) {
                success = true;
                setTimeout(() => { success = false; }, 2500);
            }
        });
        if (!isHtmx) {
            form.addEventListener('submit', () => { submitting = true; });
        }
    "
    :disabled="submitting || success"
    :class="{ 'submit-button--submitting': submitting, 'submit-button--success': success }"
    {{ $attributes->merge(['class' => 'submit-button shiny-cta']) }}>
    <template x-if="submitting">
        <span class="submit-button__content">
            <span class="submit-button__spinner" aria-hidden="true"></span>
            <span>{{ $savingLabel }}</span>
        </span>
    </template>
    <template x-if="!submitting && success">
        <span class="submit-button__content">
            <span aria-hidden="true">✓</span>
            <span>{{ $savedLabel }}</span>
        </span>
    </template>
    <template x-if="!submitting && !success">
        <span>{{ $label }}</span>
    </template>
</button>
@endif
