@php($other = app()->isLocale('sr') ? 'en' : 'sr')
@php($name = ['en' => 'English', 'sr' => 'Srpski'][$other])
@if (isset($flag))
    <a href="{{ url()->current() }}?lang={{ $other }}" lang="{{ $other }}" hreflang="{{ $other }}" class="{{ $flag }}" title="{{ $name }}"><img src="{{ asset("images/flags/{$other}.svg") }}" alt="{{ $name }}" width="30" height="20"></a>
@else
    <a href="{{ url()->current() }}?lang={{ $other }}" lang="{{ $other }}" hreflang="{{ $other }}">{{ $name }}</a>
@endif
