{{-- Loaded into #modal-container, like <x-modals.modal>. Buttons inside can call close(). --}}
@props([
    'id' => 'main-modal',
    'title',
    'size' => 'md',
    'closeable' => true,
    'actions' => null,
    'container' => 'modal-container',
])

<div id="{{ $id }}" role="dialog" aria-modal="true" aria-labelledby="{{ $id }}-title"
    {{ $attributes->class(['v2-dialog', 'v2-dialog--'.$size]) }}
    x-data="{
        opener: null,
        init() {
            this.opener = document.activeElement;
            document.body.style.overflow = 'hidden';
            this.$nextTick(() => (this.focusable(this.$refs.body)[0] ?? this.focusable(this.$refs.panel)[0])?.focus());
        },
        focusable(root) {
            return [...root.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]):not([type=hidden]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex=\'-1\'])')];
        },
        trap(event) {
            const items = this.focusable(this.$refs.panel);
            const edge = event.shiftKey ? items[0] : items.at(-1);
            if (document.activeElement === edge) {
                event.preventDefault();
                (event.shiftKey ? items.at(-1) : items[0])?.focus();
            }
        },
        close() {
            document.body.style.overflow = '';
            document.getElementById('{{ $container }}').innerHTML = '';
            if (this.opener?.isConnected) { this.opener.focus(); }
        },
    }"
    @keydown.escape.window="close()"
    @keydown.tab="trap($event)"
    @modal:close.window="close()">
    <div class="v2-dialog__overlay" @click="close()" aria-hidden="true"></div>
    <div class="v2-dialog__panel" x-ref="panel">
        <header class="v2-dialog__head">
            <h2 id="{{ $id }}-title" class="v2-title">{{ $title }}</h2>
            @if ($closeable)
                <button type="button" class="v2-dialog__close" @click="close()" aria-label="{{ __('ui_v2.close') }}">&times;</button>
            @endif
        </header>
        <div class="v2-dialog__body" x-ref="body">
            {{ $slot }}
            @if ($actions)
                <div {{ $actions->attributes->class('v2-dialog__actions') }}>{{ $actions }}</div>
            @endif
        </div>
    </div>
</div>
