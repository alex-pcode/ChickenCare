{{-- $list: the Alpine array of messages to show --}}
<x-v2.banner type="error" x-show="{{ $list }}.length > 0" x-cloak>
    <div>{{ __('ui_v2.expenses.errors_heading') }}</div>
    <div x-text="{{ $list }}.join(', ')"></div>
</x-v2.banner>
