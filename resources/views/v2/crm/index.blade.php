@extends('layouts.app')

@section('title', __('crm.page.title'))

@section('content')
<div class="crmv2">
    {{-- Tabs first, as on Reports, so they stay put. Only the content under the panel is swapped. --}}
    <div class="crmv2-nav">
        @include('crm.partials.tabs', ['active' => $activeTab])
    </div>

    @include('crm.partials.hero')

    <div class="has-loading-skeleton" id="crm-tab-content" data-loading-skeleton="crm-tab">
        @include("crm.partials.tab-{$activeTab}")
    </div>
</div>
@endsection
