@extends('layouts.app')

@section('title', __('crm.page.title'))

@section('content')
<div class="crmv2">
    <div class="crmv2-grid">
        @include('crm.partials.hero')

        <div class="crmv2-main">
            @include('crm.partials.tabs', ['active' => $activeTab])

            <div class="has-loading-skeleton" id="crm-tab-content" data-loading-skeleton="crm-tab">
                @include("crm.partials.tab-{$activeTab}")
            </div>
        </div>
    </div>
</div>
@endsection
