@extends('layouts.app')

@section('title', __('viability.page.title'))

@section('content')
    @include('viability.partials.calculator', ['newDefaults' => $newDefaults])
@endsection
