@extends('appmanager::admin.layout.w3apps')

@section('w3apps_main')

        <div class="container-fluid w3apps-page w3dash-page" data-w3apps-page="dashboard" data-w3apps-title="{{ $page_title }}">
                        <div class="row page-titles mx-0 mb-3">
                <div class="col-sm-6 p-0">
                    <div class="welcome-text">
                        <h4 class="text-primary">{{ $page_title }}</h4>
                        <p class="mb-0">{{ $page_tagline }}</p>
                    </div>
                </div>
                <div class="col-sm-6 p-0 justify-content-sm-end mt-2 mt-sm-0 d-flex">
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="{{ route('admin.appmanager.dashboard.index') }}">{{ __('appmanager::appmanager.title_w3apps') }}</a></li>
                        <li class="breadcrumb-item active"><a href="javascript:void(0)">{{ $page_title }}</a></li>
                    </ol>
                </div>
            </div>

            <div class="d-flex justify-content-end mb-3">
                <form action="{{ route('admin.appmanager.dashboard.index') }}" method="get" class="d-flex align-items-center justify-content-end filter-box w3dash-filter-box flex-wrap" id="FilterW3appsDashboardForm" style="gap: 5px;">
                    <select name="sort_by" id="W3appsDashboardFilterSelect" class="default-select form-control w-auto" title="Time range">
                        @foreach (['all_time' => 'All Time', 'last_24_hours' => 'Last 24 Hours', 'last_7_days' => 'Last 7 Days', 'this_week' => 'This Week', 'this_month' => 'This Month', 'this_year' => 'This Year', 'range' => 'Range'] as $val => $label)
                            <option value="{{ $val }}" @selected(($sortBy ?? 'last_7_days') === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <div id="W3appsDashboardFilterRange" class="w3dash-filter-range">
                        <input type="hidden" name="from" id="W3appsDashboardFrom" value="{{ $filterFrom ?? '' }}">
                        <input type="hidden" name="to" id="W3appsDashboardTo" value="{{ $filterTo ?? '' }}">
                        <input type="text" class="form-control w-auto DateRangePicker w3dash-global-daterange" name="daterange" id="W3appsDashboardDateRange" value="" aria-label="Date range" autocomplete="off" readonly>
                    </div>
                    <button type="submit" class="btn btn-primary">Filter</button>
                </form>
            </div>
            <div class="row g-3 mb-3 w3dash-kpi-row">
                <div class="col-xl-3 col-md-6">
                    <div class="card h-100 mb-0">
                        <div class="card-body w3dash-kpi-card">
                            <div class="w3dash-kpi-inner">
                                <span class="w3dash-kpi-icon bg-primary-subtle text-primary" aria-hidden="true"><i class="icon-box"></i></span>
                                <div class="w3dash-kpi-main">
                                    <p class="w3dash-kpi-value mb-0">{{ $dashStats['w3apps_total'] ?? 0 }}</p>
                                    <p class="w3dash-kpi-label mb-0">Total W3Apps</p>
                                </div>
                            </div>
                            <div class="w3dash-kpi-meta">
                                <span class="w3dash-kpi-meta-item"><i class="icon-download" aria-hidden="true"></i>{{ number_format($dashStats['downloads'] ?? 0) }} Downloads</span>
                                <span class="w3dash-kpi-meta-item w3dash-kpi-meta-rating"><i class="fa-solid fa-star" aria-hidden="true"></i>{{ $dashStats['avg_rating'] ?? '0.0' }} Rating</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6">
                    <div class="card h-100 mb-0">
                        <div class="card-body w3dash-kpi-card">
                            <div class="w3dash-kpi-inner">
                                <span class="w3dash-kpi-icon bg-success-subtle text-success" aria-hidden="true"><i class="icon-puzzle"></i></span>
                                <div class="w3dash-kpi-main">
                                    <p class="w3dash-kpi-value mb-0">{{ $dashStats['modules'] ?? 0 }}</p>
                                    <p class="w3dash-kpi-label mb-0">Modules</p>
                                </div>
                            </div>
                            <div class="w3dash-kpi-meta">
                                <span class="w3dash-kpi-meta-item"><i class="icon-download" aria-hidden="true"></i>{{ number_format($dashStats['type_meta']['M']['downloads'] ?? 0) }} Downloads</span>
                                <span class="w3dash-kpi-meta-item w3dash-kpi-meta-rating"><i class="fa-solid fa-star" aria-hidden="true"></i>{{ $dashStats['type_meta']['M']['avg_rating'] ?? '0.0' }} Rating</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6">
                    <div class="card h-100 mb-0">
                        <div class="card-body w3dash-kpi-card">
                            <div class="w3dash-kpi-inner">
                                <span class="w3dash-kpi-icon w3dash-kpi-icon--purple" aria-hidden="true"><i class="icon-monitor"></i></span>
                                <div class="w3dash-kpi-main">
                                    <p class="w3dash-kpi-value mb-0">{{ $dashStats['themes_website'] ?? 0 }}</p>
                                    <p class="w3dash-kpi-label mb-0">Website Themes</p>
                                </div>
                            </div>
                            <div class="w3dash-kpi-meta">
                                <span class="w3dash-kpi-meta-item"><i class="icon-download" aria-hidden="true"></i>{{ number_format($dashStats['type_meta']['T']['downloads'] ?? 0) }} Downloads</span>
                                <span class="w3dash-kpi-meta-item w3dash-kpi-meta-rating"><i class="fa-solid fa-star" aria-hidden="true"></i>{{ $dashStats['type_meta']['T']['avg_rating'] ?? '0.0' }} Rating</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6">
                    <div class="card h-100 mb-0">
                        <div class="card-body w3dash-kpi-card">
                            <div class="w3dash-kpi-inner">
                                <span class="w3dash-kpi-icon bg-warning-subtle text-warning" aria-hidden="true"><i class="icon-grid"></i></span>
                                <div class="w3dash-kpi-main">
                                    <p class="w3dash-kpi-value mb-0">{{ $dashStats['themes_admin'] ?? 0 }}</p>
                                    <p class="w3dash-kpi-label mb-0">Admin Themes</p>
                                </div>
                            </div>
                            <div class="w3dash-kpi-meta">
                                <span class="w3dash-kpi-meta-item"><i class="icon-download" aria-hidden="true"></i>{{ number_format($dashStats['type_meta']['A']['downloads'] ?? 0) }} Downloads</span>
                                <span class="w3dash-kpi-meta-item w3dash-kpi-meta-rating"><i class="fa-solid fa-star" aria-hidden="true"></i>{{ $dashStats['type_meta']['A']['avg_rating'] ?? '0.0' }} Rating</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="row g-3 mb-3 align-items-stretch">
                <div class="col-xl-7 col-lg-12">
                    <div class="card h-100">
                        <div class="card-header">
                            <h5 class="mb-0">Downloads Overview</h5>
                        </div>
                        <div class="card-body"><div id="chart-downloads" style="height:300px"></div></div>
                    </div>
                </div>
                <div class="col-xl-5 col-lg-12">
                    <div class="card h-100 w3dash-topdl-card">
                        <div class="card-header py-3">
                            <h5 class="card-title mb-0">Top Downloaded W3Apps</h5>
                        </div>
                        <div class="card-body p-0">
                            <div class="w3dash-topdl-scroll">
                                <table class="table table-sm mb-0 w3dash-topdl-table align-middle">
                                    <tbody>
@include('appmanager::admin.dashboard.partials.top_downloaded_rows')
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="row g-3 mb-3 align-items-stretch">
                <div class="col-xl-5 col-lg-12">
                    <div class="card h-100">
                        <div class="card-header"><h5 class="mb-0">W3Apps Growth</h5></div>
                        <div class="card-body"><div id="chart-growth" style="height:280px"></div></div>
                    </div>
                </div>
                <div class="col-xl-7 col-lg-12">
                    <div class="row g-3 h-100 align-items-stretch w3dash-split-row">
                        <div class="col-12">
                            <div class="card h-100 w3dash-status-card">
                                <div class="card-header py-3"><h5 class="card-title mb-0">Publication Status</h5></div>
                                <div class="card-body pt-2 pb-3">
                                    <div class="w3dash-status-body">
                                        <div id="chart-status" class="w3dash-status-chart"></div>
                                        <ul class="list-unstyled mb-0 w3dash-status-legend">
                                            @forelse ($statusLegend ?? [] as $row)
                                                <li class="w3dash-legend-row"><span class="w3dash-legend-label"><span class="w3dash-legend-dot" style="--w3dash-dot:{{ $row['color'] }}"></span>{{ $row['label'] }}</span><span class="w3dash-legend-value">{{ $row['value'] }}</span><span class="w3dash-legend-pct">{{ $row['pct'] }}%</span></li>
                                            @empty
                                                <li class="text-muted small">No status data for this period.</li>
                                            @endforelse
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="row g-3 mb-3">
                <div class="col-xl-4">
                    <div class="card h-100">
                        <div class="card-header"><h5 class="mb-0">Top Rated W3Apps</h5></div>
                        <div class="card-body">
                            <table class="table table-sm mb-0 align-middle">
                                <thead><tr><th>#</th><th>W3App</th><th>Type</th><th>Rating</th><th>Reviews</th></tr></thead>
                                <tbody>@include('appmanager::admin.dashboard.partials.top_rated_rows')</tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="col-xl-4">
                    <div class="card h-100">
                        <div class="card-header"><h5 class="mb-0">Most Active Authors</h5></div>
                        <div class="card-body">
                            <table class="table table-sm mb-0 align-middle">
                                <thead><tr><th>#</th><th>Author</th><th>W3Apps</th><th>Downloads</th><th>Rating</th></tr></thead>
                                <tbody>@include('appmanager::admin.dashboard.partials.active_authors_rows')</tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="col-xl-4">
                    <div class="card h-100">
                        <div class="card-header d-flex justify-content-between"><h5 class="mb-0">Recent Downloads</h5><a href="{{ route('admin.appmanager.downloads.history') }}" class="small">View All</a></div>
                        <div class="card-body">
                            <table class="table table-sm mb-0">
                                <thead><tr><th>Date &amp; Time</th><th>W3App</th><th>Customer</th><th>Country</th></tr></thead>
                                <tbody>@include('appmanager::admin.dashboard.partials.recent_downloads_rows')</tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

@includeWhen(!empty($jsConfig), 'appmanager::admin.partials.js_config', ['jsConfig' => $jsConfig ?? []])
    
@endsection

