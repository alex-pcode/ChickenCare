{{-- Delete confirmation loaded into #modal-container. Extra attributes go on the delete button. --}}
@props([
    'url',
    'target',
    'id' => 'delete-confirm',
    'title' => __('ui_v2.delete.title'),
    'message' => __('ui_v2.delete.message'),
    'confirmText' => __('ui_v2.delete.confirm'),
    'cancelText' => __('ui.confirm_dialog.cancel'),
    'swap' => 'outerHTML swap:500ms',
])

<x-v2.dialog :id="$id" :title="$title" size="sm">
    <p>{{ $message }}</p>
    <x-slot:actions>
        <x-v2.button variant="quiet" size="small" @click="close()">{{ $cancelText }}</x-v2.button>
        <x-v2.button variant="danger" size="small" hx-delete="{{ $url }}" hx-target="{{ $target }}" hx-swap="{{ $swap }}" :attributes="$attributes">{{ $confirmText }}</x-v2.button>
    </x-slot:actions>
</x-v2.dialog>
