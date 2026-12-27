@php
    $describe = fn (\App\Models\EggEntry $group): string => collect([
        $group->size ? __('eggs_v2.sizes.'.$group->size) : null,
        $group->color ? __('eggs_v2.colors.'.$group->color) : null,
    ])->filter()->implode(', ') ?: __('eggs_v2.groups.plain');
    $notedPlain = (int) $day['groups']->filter(fn ($group) => $group->size === null && $group->color === null)->sum('count');
    $unlistedPlain = $day['plain'] - $notedPlain;
@endphp

<div class="ev2-groups" x-data="{ open: null }" :class="{ 'is-describing': open !== null }">
    <div id="ev2-group-errors" aria-live="assertive"></div>

    @if ($day['groups']->isNotEmpty())
        <h3 class="ev2-groups__title">{{ __('eggs_v2.groups.heading') }}</h3>
        <ul class="ev2-groups__list">
            @foreach ($day['groups'] as $group)
                <li>
                    <div class="ev2-group" x-show="open !== {{ $group->id }}">
                        <span @class(['ev2-swatch', 'ev2-swatch--'.$group->color => $group->color]) aria-hidden="true"></span>
                        <p>
                            <strong>{{ trans_choice('eggs_v2.day.logged', $group->count) }}</strong>
                            <span class="dv2-muted">{{ $describe($group) }}</span>
                            @if (filled($group->notes))
                                <span class="ev2-group__note">{{ $group->notes }}</span>
                            @endif
                        </p>
                        <button type="button" class="ev2-textbtn" @click="open = {{ $group->id }}"
                                aria-label="{{ __('eggs_v2.groups.edit_label', ['eggs' => trans_choice('eggs_v2.day.logged', $group->count), 'kind' => $describe($group)]) }}">{{ __('eggs_v2.groups.edit') }}</button>
                    </div>

                    <div x-show="open === {{ $group->id }}" x-cloak x-data="{ deleting: false }">
                        <form class="ev2-form" method="POST" action="{{ route('app.eggs.v2.groups.update', $group) }}"
                              hx-put="{{ route('app.eggs.v2.groups.update', $group) }}" hx-target="#eggs-v2" hx-swap="outerHTML" hx-disable="find .dv2-btn" hx-status:422="target:#ev2-group-errors swap:innerHTML">
                            @csrf
                            @method('PUT')
                            @include('eggs.v2.partials.group-fields', ['prefix' => 'group-'.$group->id, 'group' => $group, 'count' => $group->count])
                            <div class="ev2-form__actions" x-show="!deleting">
                                <button type="submit" class="dv2-btn dv2-btn--small">{{ __('eggs_v2.groups.save') }}</button>
                                <button type="button" class="ev2-textbtn" @click="open = null; $root.closest('li').querySelector('form').reset()">{{ __('eggs_v2.groups.cancel') }}</button>
                                <button type="button" class="ev2-textbtn ev2-form__delete" @click="deleting = true">{{ __('eggs_v2.groups.delete') }}</button>
                            </div>
                        </form>
                        <form class="ev2-form__actions" x-show="deleting" method="POST" action="{{ route('app.eggs.v2.groups.destroy', $group) }}"
                              hx-delete="{{ route('app.eggs.v2.groups.destroy', $group) }}" hx-target="#eggs-v2" hx-swap="outerHTML">
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="view" value="{{ $calendar['view'] }}">
                            <p>{{ trans_choice('eggs_v2.groups.delete_question', $group->count) }}</p>
                            <button type="submit" class="dv2-btn dv2-btn--small">{{ __('eggs_v2.groups.delete') }}</button>
                            <button type="button" class="ev2-textbtn" @click="deleting = false">{{ __('eggs_v2.groups.keep') }}</button>
                        </form>
                    </div>
                </li>
            @endforeach
            @if ($unlistedPlain > 0)
                <li class="ev2-group">
                    <span class="ev2-swatch" aria-hidden="true"></span>
                    <p><strong>{{ trans_choice('eggs_v2.day.logged', $unlistedPlain) }}</strong> <span class="dv2-muted">{{ __('eggs_v2.groups.plain') }}</span></p>
                </li>
            @endif
        </ul>
    @endif

    <button type="button" class="ev2-textbtn ev2-groups__add" @click="open = 'new'; $nextTick(() => $root.querySelector('#ev2-new-count').select())" x-show="open !== 'new'">
        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.75" stroke-linecap="round" aria-hidden="true"><path d="M5 12h14M12 5v14"/></svg>
        {{ __('eggs_v2.groups.add') }}
    </button>

    <form class="ev2-form" x-show="open === 'new'" x-cloak method="POST" action="{{ route('app.eggs.v2.groups.store') }}"
          hx-post="{{ route('app.eggs.v2.groups.store') }}" hx-target="#eggs-v2" hx-swap="outerHTML" hx-disable="find .dv2-btn" hx-status:422="target:#ev2-group-errors swap:innerHTML">
        @csrf
        <input type="hidden" name="date" value="{{ $day['date']->toDateString() }}">
        @include('eggs.v2.partials.group-fields', ['prefix' => 'ev2-new', 'group' => null, 'count' => $day['plain']])
        @if ($day['plain'] > 0)
            <label class="ev2-check">
                <input type="checkbox" name="already_counted" value="1" checked>
                <span>{{ trans_choice('eggs_v2.groups.already_counted', $day['total']) }}</span>
            </label>
        @elseif ($day['total'] === 0)
            <input type="hidden" name="already_counted" value="1">
        @endif
        <div class="ev2-form__actions">
            <button type="submit" class="dv2-btn dv2-btn--small">{{ __('eggs_v2.groups.save') }}</button>
            <button type="button" class="ev2-textbtn" @click="open = null">{{ __('eggs_v2.groups.cancel') }}</button>
        </div>
    </form>
</div>
