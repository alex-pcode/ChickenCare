{{-- Thin dividers; rows turn compact when the table is narrow. --}}
@props([
    'bodyId' => null,
    'caption' => null,
    'head' => null,
])

<div {{ $attributes->class('v2-table-wrap') }}>
    <table class="v2-table">
        @if ($caption)
            <caption class="v2-sr">{{ $caption }}</caption>
        @endif
        @if ($head)
            <thead><tr>{{ $head }}</tr></thead>
        @endif
        <tbody @if ($bodyId) id="{{ $bodyId }}" @endif>
            {{ $slot }}
        </tbody>
    </table>
</div>
