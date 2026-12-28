@extends('appmanager::admin.layout.w3apps')

@section('w3apps_main')

        <div class="container-fluid w3apps-page w3rev-page w3dash-page" data-w3apps-page="submissions-review" data-w3apps-title="{{ $page_title }}">
                        <div class="row page-titles mx-0 mb-3">
                <div class="col-sm-6 p-0">
                    <div class="welcome-text">
                        <h4 class="text-primary">{{ $page_title }}</h4>
                        <p class="mb-0">{{ $page_tagline }}</p>
                    </div>
                </div>
                <div class="col-sm-6 p-0 justify-content-sm-end mt-2 mt-sm-0 d-flex">
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="{{ route('admin.appmanager.w3apps.index') }}">{{ __('appmanager::appmanager.breadcrumb_w3apps') }}</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('admin.appmanager.submissions.dashboard') }}">{{ __('appmanager::appmanager.submissions_reviews') }}</a></li>
                        <li class="breadcrumb-item active"><a href="javascript:void(0)">{{ $breadcrumb_active ?? $page_title }}</a></li>
                    </ol>
                </div>
            </div>

            <div class="d-flex justify-content-end mb-3">
                <form action="{{ route('admin.appmanager.submissions.dashboard') }}" method="get" class="d-flex align-items-center justify-content-end filter-box w3dash-filter-box flex-wrap" id="FilterW3revForm" style="gap: 5px;">
                    <select name="sort_by" id="W3revFilterSelect" class="default-select form-control w-auto" title="Time range">
                        @foreach (['all_time' => 'All Time', 'last_24_hours' => 'Last 24 Hours', 'last_7_days' => 'Last 7 Days', 'this_week' => 'This Week', 'this_month' => 'This Month', 'this_year' => 'This Year', 'range' => 'Range'] as $val => $label)
                            <option value="{{ $val }}" @selected(($sortBy ?? 'last_7_days') === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <div id="W3revFilterRange" class="w3dash-filter-range">
                        <input type="hidden" name="from" id="W3revFrom" value="{{ $filterFrom ?? '' }}">
                        <input type="hidden" name="to" id="W3revTo" value="{{ $filterTo ?? '' }}">
                        <input type="text" class="form-control w-auto DateRangePicker w3dash-global-daterange" name="daterange" id="W3revDateRange" value="" aria-label="Date range" autocomplete="off" readonly>
                    </div>
                    <button type="submit" class="btn btn-primary">Filter</button>
                    <button type="button" class="btn btn-primary" disabled title="{{ __('appmanager::appmanager.export_coming_soon') }}"><i class="icon-download"></i> {{ __('appmanager::appmanager.export') }}</button>
                </form>
            </div>
            <div class="row g-3 mb-3 w3rev-stat-row">
                <div class="col-xl col-md-6">
                    <div class="card h-100 mb-0 w3rev-stat-card">
                        <div class="card-body w3rev-stat-card-body">
                            <div class="w3rev-stat-inner">
                                <span class="w3rev-stat-ico w3rev-stat-ico--primary" aria-hidden="true"><i class="icon-layers"></i></span>
                                <div class="w3rev-stat-main">
                                    <p class="w3rev-stat-label mb-0">Total Reviews</p>
                                    <p class="w3rev-stat-value mb-0">{{ array_sum($stats) }}</p>
                                </div>
                                <div class="w3rev-stat-trend">
                                    <p class="w3rev-stat-delta text-success mb-0">↑ +12%</p>
                                    <p class="w3rev-stat-period mb-0">vs. previous 7 days</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl col-md-6">
                    <div class="card h-100 mb-0 w3rev-stat-card">
                        <div class="card-body w3rev-stat-card-body">
                            <div class="w3rev-stat-inner">
                                <span class="w3rev-stat-ico w3rev-stat-ico--warning" aria-hidden="true"><i class="icon-clock"></i></span>
                                <div class="w3rev-stat-main">
                                    <p class="w3rev-stat-label mb-0">Pending</p>
                                    <p class="w3rev-stat-value mb-0">{{ $stats['queue'] ?? 0 }}</p>
                                </div>
                                <div class="w3rev-stat-trend">
                                    <p class="w3rev-stat-delta text-danger mb-0">↑ +20%</p>
                                    <p class="w3rev-stat-period mb-0">vs. previous 7 days</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl col-md-6">
                    <div class="card h-100 mb-0 w3rev-stat-card">
                        <div class="card-body w3rev-stat-card-body">
                            <div class="w3rev-stat-inner">
                                <span class="w3rev-stat-ico w3rev-stat-ico--success" aria-hidden="true"><i class="icon-check"></i></span>
                                <div class="w3rev-stat-main">
                                    <p class="w3rev-stat-label mb-0">Approved</p>
                                    <p class="w3rev-stat-value mb-0">{{ $stats['approved'] ?? 0 }}</p>
                                </div>
                                <div class="w3rev-stat-trend">
                                    <p class="w3rev-stat-delta text-success mb-0">↑ +14%</p>
                                    <p class="w3rev-stat-period mb-0">vs. previous 7 days</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl col-md-6">
                    <div class="card h-100 mb-0 w3rev-stat-card">
                        <div class="card-body w3rev-stat-card-body">
                            <div class="w3rev-stat-inner">
                                <span class="w3rev-stat-ico w3rev-stat-ico--danger" aria-hidden="true"><i class="icon-close"></i></span>
                                <div class="w3rev-stat-main">
                                    <p class="w3rev-stat-label mb-0">Rejected</p>
                                    <p class="w3rev-stat-value mb-0">{{ $stats['rejected'] ?? 0 }}</p>
                                </div>
                                <div class="w3rev-stat-trend">
                                    <p class="w3rev-stat-delta text-success mb-0">↓ −11%</p>
                                    <p class="w3rev-stat-period mb-0">vs. previous 7 days</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl col-md-6">
                    <div class="card h-100 mb-0 w3rev-stat-card">
                        <div class="card-body w3rev-stat-card-body">
                            <div class="w3rev-stat-inner">
                                <span class="w3rev-stat-ico w3rev-stat-ico--purple" aria-hidden="true"><i class="fa-solid fa-users"></i></span>
                                <div class="w3rev-stat-main">
                                    <p class="w3rev-stat-label mb-0">Changes Requested</p>
                                    <p class="w3rev-stat-value mb-0">{{ $stats['changes'] ?? 0 }}</p>
                                </div>
                                <div class="w3rev-stat-trend">
                                    <p class="w3rev-stat-delta text-muted mb-0">0%</p>
                                    <p class="w3rev-stat-period mb-0">vs. previous 7 days</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-3 mb-3 align-items-stretch">
                <div class="col-xl-7">
                    <div class="card w3apps-list-card h-100 mb-0">
                        <div class="card-header">
                            <h4 class="card-title">Review Queue ({{ $stats['queue'] ?? 0 }})</h4>
                            <div>
                                <a href="{{ route('admin.appmanager.submissions.pending') }}" class="btn btn-primary btn-sm">View All</a>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-responsive-md mb-0 w3apps-table">
                                    <thead>
                                        <tr>
                                            <th><strong>S.No.</strong></th>
                                            <th><strong>Item</strong></th>
                                            <th><strong>Type</strong></th>
                                            <th><strong>Author</strong></th>
                                            <th><strong>Submitted On</strong></th>
                                            <th><strong>Priority</strong></th>
                                            <th><strong>Status</strong></th>
                                            <th class="text-center"><strong>Actions</strong></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @include('appmanager::admin.submissions.partials.dashboard_queue_rows')
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="card-footer py-2">
                            <span class="small text-muted">{{ __('appmanager::appmanager.showing_latest_queue', ['count' => $recentSubmissions->count()]) }}</span>
                        </div>
                    </div>
                </div>
                <div class="col-xl-5">
                    <div class="card w3apps-list-card h-100 mb-0">
                        <div class="card-header">
                            <h4 class="card-title">{{ __('appmanager::appmanager.title_submission_history') }}</h4>
                            <div>
                                <a href="{{ route('admin.appmanager.submissions.history') }}" class="btn btn-primary btn-sm">{{ __('appmanager::appmanager.view_all') }}</a>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-responsive-md mb-0 w3apps-table">
                                    <thead>
                                        <tr>
                                            <th><strong>#</strong></th>
                                            <th><strong>Product</strong></th>
                                            <th><strong>Version</strong></th>
                                            <th><strong>Status</strong></th>
                                            <th><strong>Reviewed</strong></th>
                                            <th class="text-center"><strong>Action</strong></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @include('appmanager::admin.submissions.partials.dashboard_history_rows')
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            @php
                $chartTrendSum = array_sum($jsConfig['submissionChart']['trend']['submitted'] ?? []);
                $hasCharts = ($typeTotal ?? 0) > 0 || $chartTrendSum > 0;
            @endphp
            @if ($hasCharts)
            <div class="row g-3 mb-3 align-items-stretch w3rev-charts-row">
                <div class="col-xl-8">
                    <div class="card h-100 mb-0 w3rev-panel w3rev-chart-card">
                        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                            <h4 class="card-title d-flex align-items-center gap-2 mb-0">
                                <span class="w3rev-panel-ico" aria-hidden="true"><i class="icon-chart-bar"></i></span>
                                Review Status Trend
                            </h4>
                        </div>
                        <div class="card-body pt-2">
                            <div id="chart-review-trend"></div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-4">
                    <div class="card h-100 mb-0 w3rev-panel w3rev-chart-card">
                        <div class="card-header">
                            <h4 class="card-title d-flex align-items-center gap-2 mb-0">
                                <span class="w3rev-panel-ico" aria-hidden="true"><i class="icon-pie-chart"></i></span>
                                Review Types Overview
                            </h4>
                        </div>
                        <div class="card-body">
                            <div class="w3rev-type-body">
                                <div id="chart-review-types" class="w3rev-type-chart"></div>
                                <ul class="list-unstyled mb-0 w3rev-type-legend">
                                    @php $palette = ['#316AFF', '#22c55e', '#14b8a6', '#94a3b8', '#f59e0b']; $pi = 0; @endphp
                                    @foreach ($typeBreakdown as $code => $count)
                                        @php
                                            $label = config('appmanager.w3app_types.'.$code, $code);
                                            $pct = $typeTotal > 0 ? round(((int) $count / $typeTotal) * 100, 1) : 0;
                                            $dot = $palette[$pi % count($palette)];
                                            $pi++;
                                        @endphp
                                        <li class="w3rev-legend-row">
                                            <span class="w3rev-legend-label"><span class="w3rev-legend-dot" style="--w3rev-dot:{{ $dot }}"></span>{{ $label }}</span>
                                            <span class="w3rev-legend-value">{{ $count }}</span>
                                            <span class="w3rev-legend-pct">{{ $pct }}%</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            @else
                <p class="text-muted small mb-3">{{ __('appmanager::appmanager.charts_hidden_until_data') }}</p>
            @endif
        </div>

@includeWhen(!empty($jsConfig), 'appmanager::admin.partials.js_config', ['jsConfig' => $jsConfig ?? []])
    
@endsection

