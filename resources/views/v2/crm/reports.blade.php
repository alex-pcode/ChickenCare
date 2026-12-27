@extends('layouts.app')

@section('title', __('crm.reports.page_title'))

@section('content')
<div class="crmr">
    <div id="crm-reports-content">
        @include($reportView === 'customer' ? 'crm.partials.tab-reports-customer' : 'crm.partials.tab-reports-overview')
    </div>
</div>
@endsection
