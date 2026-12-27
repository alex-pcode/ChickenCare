{{-- Same saving / saved states as <x-forms.submit-button>. --}}
@props([
    'label' => null,
    'savingLabel' => null,
    'savedLabel' => null,
    'variant' => 'yolk',
    'size' => null,
])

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
    :aria-busy="submitting"
    {{ $attributes->class(['v2-btn', 'v2-btn--'.$variant, 'v2-btn--small' => $size === 'small']) }}>
    <span x-show="!submitting && !success">{{ $label ?? __('ui.submit_button.default') }}</span>
    <span x-show="submitting" x-cloak>{{ $savingLabel ?? __('ui.submit_button.saving') }}</span>
    <span x-show="!submitting && success" x-cloak><span aria-hidden="true">✓</span> {{ $savedLabel ?? __('ui.submit_button.saved') }}</span>
</button>
