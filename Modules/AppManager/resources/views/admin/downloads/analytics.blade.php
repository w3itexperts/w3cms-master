@extends('appmanager::admin.layout.w3apps')

@section('w3apps_main')

        <div class="container-fluid w3apps-page w3da-page w3dash-page" data-w3apps-page="download-analytics" data-w3apps-title="{{ $page_title }}">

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
                        <li class="breadcrumb-item"><a href="{{ route('admin.appmanager.downloads.analytics') }}">{{ __('appmanager::appmanager.breadcrumb_downloads') }}</a></li>
                        <li class="breadcrumb-item active"><a href="javascript:void(0)">{{ $breadcrumb_active ?? $page_title }}</a></li>
                    </ol>
                </div>
            </div>

            <div class="d-flex justify-content-end mb-3">
                <form action="{{ route('admin.appmanager.downloads.analytics') }}" method="get" class="d-flex align-items-center justify-content-end filter-box w3dash-filter-box flex-wrap" id="FilterW3daForm" style="gap: 5px;">
                    <input type="text" name="from" class="form-control datetimepicker w-auto" value="{{ $from }}" aria-label="From date" placeholder="From Date" autocomplete="off">
                    <input type="text" name="to" class="form-control datetimepicker w-auto" value="{{ $to }}" aria-label="To date" placeholder="To Date" autocomplete="off">
                    <button type="submit" class="btn btn-primary">Filter</button>
                    <a href="{{ route('admin.appmanager.downloads.analytics_export', request()->only(['from', 'to'])) }}" class="btn btn-primary"><i class="icon-download"></i> {{ __('appmanager::appmanager.export') }}</a>
                </form>
            </div>

            <div class="row g-3 mb-3 w3dl-stat-row">
                <div class="col-xl-3 col-md-6">
                    <div class="card h-100 mb-0 w3dl-stat-card">
                        <div class="card-body w3dl-stat-card-body">
                            <div class="w3dl-stat-inner">
                                <span class="w3dl-stat-ico w3dl-stat-ico--primary" aria-hidden="true"><i class="icon-download"></i></span>
                                <div class="w3dl-stat-main">
                                    <p class="w3dl-stat-value mb-0">{{ number_format($stats['total'] ?? 0) }}</p>
                                    <p class="w3dl-stat-label mb-0">Total Downloads</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6">
                    <div class="card h-100 mb-0 w3dl-stat-card">
                        <div class="card-body w3dl-stat-card-body">
                            <div class="w3dl-stat-inner">
                                <span class="w3dl-stat-ico w3dl-stat-ico--primary" aria-hidden="true"><i class="fa-solid fa-users"></i></span>
                                <div class="w3dl-stat-main">
                                    <p class="w3dl-stat-value mb-0">{{ number_format($stats['unique_users'] ?? 0) }}</p>
                                    <p class="w3dl-stat-label mb-0">Unique Downloaders</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6">
                    <div class="card h-100 mb-0 w3dl-stat-card">
                        <div class="card-body w3dl-stat-card-body">
                            <div class="w3dl-stat-inner">
                                <span class="w3dl-stat-ico w3dl-stat-ico--warning" aria-hidden="true"><i class="icon-box"></i></span>
                                <div class="w3dl-stat-main">
                                    <p class="w3dl-stat-value mb-0">{{ number_format($stats['w3apps_downloaded'] ?? 0) }}</p>
                                    <p class="w3dl-stat-label mb-0">Products Downloaded</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6">
                    <div class="card h-100 mb-0 w3dl-stat-card">
                        <div class="card-body w3dl-stat-card-body">
                            <div class="w3dl-stat-inner">
                                <span class="w3dl-stat-ico w3dl-stat-ico--purple" aria-hidden="true"><i class="icon-layers"></i></span>
                                <div class="w3dl-stat-main">
                                    <p class="w3dl-stat-value mb-0">{{ number_format($stats['period'] ?? 0) }}</p>
                                    <p class="w3dl-stat-label mb-0">Downloads in Period</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-3 mb-3 align-items-stretch w3da-charts-row">
                <div class="col-xl-8">
                    <div class="card h-100 mb-0 w3da-panel w3da-chart-card">
                        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                            <h5 class="mb-0 d-flex align-items-center gap-2">
                                <span class="w3da-panel-ico" aria-hidden="true"><i class="icon-chart-bar"></i></span>
                                Download Trend
                            </h5>
                            <div class="btn-group w3da-chart-tabs" role="group" aria-label="Trend metric">
                                <input type="radio" class="btn-check" name="w3daTrendMetric" id="w3daTrendDownloads" checked autocomplete="off">
                                <label class="btn btn-outline-primary btn-sm" for="w3daTrendDownloads">Downloads</label>
                                <input type="radio" class="btn-check" name="w3daTrendMetric" id="w3daTrendUnique" autocomplete="off">
                                <label class="btn btn-outline-primary btn-sm" for="w3daTrendUnique">Unique Downloaders</label>
                            </div>
                        </div>
                        <div class="card-body w3da-trend-body">
                            <div id="chart-dl-trend" class="w3da-trend-chart"></div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-4">
                    <div class="card h-100 mb-0 w3da-panel w3da-chart-card">
                        <div class="card-header">
                            <h5 class="mb-0 d-flex align-items-center gap-2">
                                <span class="w3da-panel-ico" aria-hidden="true"><i class="icon-shield"></i></span>
                                Downloads by Type
                            </h5>
                        </div>
                        <div class="card-body w3da-type-card-body">
                            <div class="w3da-type-body">
                                <div id="chart-dl-type" class="w3da-type-chart"></div>
                                <ul class="list-unstyled mb-0 w3da-type-legend">
                                    @forelse ($typeLegend ?? [] as $item)
                                        <li class="w3da-legend-row">
                                            <span class="w3da-legend-label"><span class="w3da-legend-dot" style="--w3da-dot:{{ $item['color'] }}"></span>{{ $item['label'] }}</span>
                                            <span class="w3da-legend-value">{{ number_format($item['value']) }}</span>
                                            <span class="w3da-legend-pct">{{ $item['pct'] }}%</span>
                                        </li>
                                    @empty
                                        <li class="text-muted small py-2">{{ __('appmanager::appmanager.no_downloads_found') }}</li>
                                    @endforelse
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-3">
                <div class="col-xl-6">
                    <div class="card w3apps-list-card h-100 mb-0">
                        <div class="card-header">
                            <h4 class="card-title">Top Downloaded Products</h4>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-responsive-md mb-0 w3apps-table">
                                    <thead>
                                        <tr>
                                            <th><strong>#</strong></th>
                                            <th class="w3c-preview"><strong>Preview</strong></th>
                                            <th><strong>Product (W3App)</strong></th>
                                            <th><strong>Type</strong></th>
                                            <th><strong>Downloads</strong></th>
                                            <th><strong>Growth</strong></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @include('appmanager::admin.downloads.partials.analytics_top_products', ['topProducts' => $topProducts ?? collect()])
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-6">
                    <div class="card w3apps-list-card h-100 mb-0">
                        <div class="card-header">
                            <h4 class="card-title">Recent Download History</h4>
                            <div>
                                <a href="{{ route('admin.appmanager.downloads.history') }}" class="btn btn-primary btn-sm">View All</a>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-responsive-md mb-0 w3apps-table">
                                    <thead>
                                        <tr>
                                            <th><strong>#</strong></th>
                                            <th class="w3c-preview"><strong>Preview</strong></th>
                                            <th><strong>Product (W3App)</strong></th>
                                            <th><strong>Version</strong></th>
                                            <th><strong>Downloader</strong></th>
                                            <th><strong>IP Address</strong></th>
                                            <th><strong>Downloaded On</strong></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @include('appmanager::admin.downloads.partials.analytics_recent_rows', ['recentDownloads' => $recentDownloads ?? collect()])
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

@includeWhen(!empty($jsConfig), 'appmanager::admin.partials.js_config', ['jsConfig' => $jsConfig ?? []])
    
@endsection

