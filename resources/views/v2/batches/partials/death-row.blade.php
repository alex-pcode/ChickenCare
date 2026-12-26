@php($cause = $death->cause->value ?? $death->cause)

<div class="v2-card bv2-row" id="death-{{ $death->id }}">
    <p class="v2-timeline__meta">
        <span>{{ $death->date->translatedFormat('d. M Y.') }}</span>
        <x-v2.badge>{{ __('ui_v2.batches.causes.'.$cause) }}</x-v2.badge>
    </p>
    <p><strong>{{ trans_choice('ui_v2.batches.birds_count', $death->count, ['count' => $death->count]) }}</strong></p>
    <p>{{ $death->description }}</p>
    @if ($death->notes)
        <p class="v2-muted">{{ \Illuminate\Support\Str::limit($death->notes, 100) }}</p>
    @endif
    <div class="bv2-actions">
        <x-v2.button variant="quiet" size="small" aria-label="{{ __('ui_v2.batches.edit') }}: {{ $death->description }}"
            hx-get="{{ route('app.batches.deaths.edit', [$batch, $death]) }}" hx-target="#death-form-area" hx-swap="innerHTML">{{ __('ui_v2.batches.edit') }}</x-v2.button>
        <x-v2.button variant="quiet" size="small" aria-label="{{ __('ui_v2.batches.delete') }}: {{ $death->description }}"
            hx-delete="{{ route('app.batches.deaths.destroy', [$batch, $death]) }}" hx-target="#death-{{ $death->id }}" hx-swap="outerHTML swap:500ms"
            hx-confirm="{{ __('ui_v2.batches.delete_death_confirm') }}">{{ __('ui_v2.batches.delete') }}</x-v2.button>
    </div>
</div>
