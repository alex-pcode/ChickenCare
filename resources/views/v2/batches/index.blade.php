@extends('layouts.app')

@section('title', __('batches.page.title'))

@section('content')
<div class="bl2" x-data x-on:modal:close.window="document.getElementById('modal-container').innerHTML = ''">
    @include('batches.partials.hero')

    <nav class="v2-tabs" aria-label="{{ __('batches.filters.label') }}">
        @foreach (['active', 'archived', 'all'] as $option)
            <a href="{{ route('app.batches.index', ['filter' => $option]) }}" class="v2-tab"
                @if ($filter === $option) aria-current="page" @endif>{{ __('batches.filters.'.$option) }}</a>
        @endforeach
    </nav>

    @include('batches.partials.batches-table')
</div>
@endsection
