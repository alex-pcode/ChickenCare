@props([
    'id',
    'title' => __('ui.confirm_dialog.title'),
    'message' => __('ui.confirm_dialog.message'),
    'variant' => 'warning',
    'confirmText' => __('ui.confirm_dialog.confirm'),
    'cancelText' => __('ui.confirm_dialog.cancel'),
])

{{-- The app has no focus plugin for x-trap, so focus is moved, kept and given back here --}}
<div x-data="{
        open: false,
        opener: null,
        show() {
            this.opener = document.activeElement;
            this.open = true;
            setTimeout(() => document.getElementById('{{ $id }}-cancel')?.focus(), 50);
        },
        hide() {
            if (! this.open) { return; }
            this.open = false;
            this.opener?.focus();
        },
        trap(event) {
            const items = [...event.currentTarget.querySelectorAll('button:not([disabled])')];
            const edge = event.shiftKey ? items[0] : items.at(-1);
            if (document.activeElement === edge) {
                event.preventDefault();
                (event.shiftKey ? items.at(-1) : items[0])?.focus();
            }
        },
    }"
     x-on:open-{{ $id }}.window="show()"
     x-on:keydown.escape.window="hide()"
     x-cloak>
    <template x-teleport="body">
        <div x-show="open" class="confirm-dialog ui-v2" role="dialog" aria-modal="true" aria-labelledby="{{ $id }}-title" @keydown.tab="trap($event)">
            <div class="confirm-dialog__overlay" x-show="open" x-transition.opacity @click="hide()"></div>
            <div class="confirm-dialog__panel confirm-dialog__panel--{{ $variant }}"
                 x-show="open"
                 x-transition
                 @click.outside="hide()">
                <h3 class="confirm-dialog__title" id="{{ $id }}-title">{{ $title }}</h3>
                <p class="confirm-dialog__message">{{ $message }}</p>
                <div class="confirm-dialog__actions">
                    <button type="button" id="{{ $id }}-cancel" class="btn btn--secondary" @click="hide()">{{ $cancelText }}</button>
                    <div {{ $attributes }}>
                        {{ $slot }}
                        <button type="submit"
                                class="btn btn--primary"
                                @click="hide()">
                            {{ $confirmText }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </template>
</div>
