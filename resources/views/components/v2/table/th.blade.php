{{-- Give `column` and `url` for a sort link; hx-target, hx-swap and aria-label pass to the link. --}}
@props([
    'column' => null,
    'sort' => null,
    'dir' => 'asc',
    'url' => null,
    'num' => false,
])

@php
    $sortable = $column !== null && $url !== null;
    $active = $sortable && $sort === $column;
    $nextDir = $active && $dir === 'asc' ? 'desc' : 'asc';
@endphp

@if ($sortable)
    <th scope="col" @class(['v2-th--sort', 'v2-th--num' => $num]) aria-sort="{{ $active ? ($dir === 'asc' ? 'ascending' : 'descending') : 'none' }}">
        <a href="#" hx-get="{{ url()->query($url, ['sort' => $column, 'dir' => $nextDir]) }}" {{ $attributes->class(['v2-sort', 'is-active' => $active]) }}>
            {{ $slot }}
            @if ($active)<span aria-hidden="true">{{ $dir === 'asc' ? '↑' : '↓' }}</span>@endif
        </a>
    </th>
@else
    <th scope="col" {{ $attributes->class(['v2-th--num' => $num]) }}>{{ $slot }}</th>
@endif
