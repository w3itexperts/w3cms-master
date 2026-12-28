@extends('appmanager::admin.layout.w3apps')

@section('w3apps_main')

        <div class="container-fluid w3apps-page w3dl-page" data-w3apps-page="download-history" data-w3apps-title="{{ $page_title }}">
                        <div class="row page-titles mx-0 mb-3">
                <div class="col-sm-6 p-0">
                    <div class="welcome-text">
                        <h4>{{ $page_title }}</h4>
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


            <div class="row g-3 mb-3 w3dl-stat-row">
                <div class="col-xl-3 col-md-6">
                    <div class="card h-100 mb-0 w3dl-stat-card">
                        <div class="card-body w3dl-stat-card-body">
                            <div class="w3dl-stat-inner">
                                <span class="w3dl-stat-ico w3dl-stat-ico--primary" aria-hidden="true"><i class="icon-cloud-download"></i></span>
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
                                <span class="w3dl-stat-ico w3dl-stat-ico--success" aria-hidden="true"><i class="fa-solid fa-users"></i></span>
                                <div class="w3dl-stat-main">
                                    <p class="w3dl-stat-value mb-0">{{ number_format($stats['unique_users'] ?? 0) }}</p>
                                    <p class="w3dl-stat-label mb-0">Unique Users</p>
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
                                    <p class="w3dl-stat-value mb-0">{{ number_format($stats['unique_w3apps'] ?? 0) }}</p>
                                    <p class="w3dl-stat-label mb-0">Unique W3Apps</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-xl-12">
                    <div class="card accordion accordion-rounded-stylish accordion-bordered" id="w3dl-search-outer">
                        <div class="accordion-header card-header justify-content-start rounded-lg" data-bs-toggle="collapse" data-bs-target="#w3dl-search-sec" aria-expanded="true">
                            <span class="accordion-header-icon"></span>
                            <h4 class="accordion-header-text m-0">Search Download History</h4>
                            <span class="accordion-header-indicator"></span>
                        </div>
                        <div class="card-body collapse show accordion__body" id="w3dl-search-sec" data-bs-parent="#w3dl-search-outer">
                            <form action="{{ route('admin.appmanager.downloads.history') }}" method="get" class="w3dl-filter-form">
                                <input type="hidden" name="todo" value="Filter">
                                <div class="row align-items-center g-2 w3dl-filter-row">
                                    <div class="mb-3 mb-xl-0 col-12 col-xl">
                                        <input type="search" name="q" class="form-control" placeholder="Search by module name, version, user or IP…" aria-label="Search downloads" value="{{ request('q') }}">
                                    </div>
                                    <div class="mb-3 mb-xl-0 col-6 col-xl-2">
                                        <select name="w3app_type" class="default-select form-control w3dl-filter-select" aria-label="W3App type">
                                            <option value="">All Types</option>
                                            <option value="A">Admin Theme</option>
                                            <option value="T">Theme</option>
                                            <option value="M">Module</option>
                                            <option value="S">Solution</option>
                                        </select>
                                    </div>
                                    <div class="mb-3 mb-xl-0 col-6 col-xl-2">
                                        <select name="download_type" class="default-select form-control w3dl-filter-select" aria-label="Download type">
                                            <option value="">All Download Types</option>
                                            <option value="manual">Manual</option>
                                            <option value="api">API</option>
                                            <option value="update">Update</option>
                                        </select>
                                    </div>
                                    <div class="mb-3 mb-xl-0 col-6 col-xl-2">
                                        <input type="number" name="user_id" min="1" class="form-control" placeholder="User ID" aria-label="User ID" value="{{ request('user_id') }}">
                                    </div>
                                    <div class="mb-3 mb-xl-0 col-6 col-xl-2">
                                        <input type="text" name="from" class="form-control datetimepicker" aria-label="From date" placeholder="From Date" value="{{ $filterFrom ?? request('from') }}" autocomplete="off">
                                    </div>
                                    <div class="mb-3 mb-xl-0 col-6 col-xl-2">
                                        <input type="text" name="to" class="form-control datetimepicker" aria-label="To date" placeholder="To Date" value="{{ $filterTo ?? request('to') }}" autocomplete="off">
                                    </div>
                                    <div class="mb-3 mb-xl-0 col-12 col-xl-auto">
                                        <div class="d-flex flex-nowrap gap-2">
                                            <input type="submit" name="search" value="Search" class="btn btn-primary">
                                            <a href="{{ route('admin.appmanager.downloads.history') }}" class="btn btn-danger">Reset</a>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-xl-12">
                    <div class="card">
                        <div class="card-header">
                            <h4 class="card-title">{{ __('appmanager::appmanager.title_download_history') }} ({{ $downloads->total() }})</h4>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-responsive-lg mb-0 align-middle">
                                    <thead>
                                        <tr>
                                            <th><strong>#</strong></th>
                                            <th><strong>W3App</strong></th>
                                            <th><strong>Version</strong></th>
                                            <th><strong>Download Type</strong></th>
                                            <th><strong>Downloaded By</strong></th>
                                            <th><strong>Domain</strong></th>
                                            <th><strong>IP Address</strong></th>
                                            <th><strong>Downloaded At</strong></th>
                                            <th class="text-center"><strong>Actions</strong></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @include('appmanager::admin.downloads.partials.history_rows')
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="card-footer w3dl-table-footer py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <span class="small text-muted">{{ __('appmanager::appmanager.pagination_summary', ['from' => $downloads->firstItem() ?? 0, 'to' => $downloads->lastItem() ?? 0, 'total' => $downloads->total()]) }}</span>
                            {{ $downloads->onEachSide(1)->links() }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    
@endsection

