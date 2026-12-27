@extends('layouts.app')

@section('title', __('crm.page.title'))

@section('content')
<div class="crmv2">
    @include('crm.partials.hero')

    {{-- Right above the content they swap --}}
    <div class="crmv2-nav">
        @include('crm.partials.tabs', ['active' => $activeTab])
    </div>

    <div class="has-loading-skeleton" id="crm-tab-content" data-loading-skeleton="crm-tab">
        @include("crm.partials.tab-{$activeTab}")
    </div>
</div>
@endsection
