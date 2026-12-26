{{-- Same events and form behaviour as <x-ui.confirm-dialog>: opens on `open-{id}` on window. --}}
@props([
    'id',
    'title' => __('ui.confirm_dialog.title'),
    'message' => __('ui.confirm_dialog.message'),
    'variant' => 'violet',
    'confirmText' => __('ui.confirm_dialog.confirm'),
    'cancelText' => __('ui.confirm_dialog.cancel'),
])

<div x-data="{
        open: false,
        opener: null,
        show() {
            this.opener = document.activeElement;
            this.open = true;
            document.body.style.overflow = 'hidden';
            // x-show reveals a frame later, and a hidden button can't take focus
            setTimeout(() => document.getElementById('{{ $id }}-cancel')?.focus(), 50);
        },
        hide() {
            if (! this.open) { return; }
            this.open = false;
            document.body.style.overflow = '';
            this.opener?.focus();
        },
        trap(event) {
            const items = [...event.currentTarget.querySelectorAll('button:not([disabled]), a[href], input:not([type=hidden])')];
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
        <div class="ui-v2 ui-v2-portal">
            <div x-show="open" class="v2-dialog v2-dialog--sm" role="dialog" aria-modal="true" aria-labelledby="{{ $id }}-title" @keydown.tab="trap($event)">
                <div class="v2-dialog__overlay" @click="hide()" aria-hidden="true"></div>
                <div class="v2-dialog__panel">
                    <header class="v2-dialog__head">
                        <h2 class="v2-title" id="{{ $id }}-title">{{ $title }}</h2>
                    </header>
                    <div class="v2-dialog__body">
                        <p>{{ $message }}</p>
                        <div class="v2-dialog__actions">
                            <x-v2.button variant="quiet" size="small" id="{{ $id }}-cancel" @click="hide()">{{ $cancelText }}</x-v2.button>
                            <div {{ $attributes }}>
                                {{ $slot }}
                                <x-v2.button type="submit" :variant="$variant" size="small" @click="hide()">{{ $confirmText }}</x-v2.button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </template>
</div>
