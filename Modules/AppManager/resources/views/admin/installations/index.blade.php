@extends('appmanager::admin.layout.w3apps')

@section('w3apps_main')

        <div class="container-fluid w3apps-page w3ins-page" data-w3apps-page="installations" data-w3apps-title="{{ $page_title }}">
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
                        <li class="breadcrumb-item active"><a href="javascript:void(0)">{{ $breadcrumb_active ?? $page_title }}</a></li>
                    </ol>
                </div>
            </div>


            <div class="row row-cols-2 row-cols-md-3 row-cols-xl-5 g-3 mb-3 w3ins-kpi-row">
                <div class="col">
                    <div class="card h-100 mb-0 w3ins-kpi-card">
                        <div class="card-body w3ins-kpi-body">
                            <div class="w3ins-kpi-inner">
                                <span class="w3ins-kpi-ico w3ins-kpi-ico--primary" aria-hidden="true"><i class="icon-cloud-download"></i></span>
                                <div class="w3ins-kpi-copy">
                                    <p class="w3ins-kpi-value mb-0">{{ number_format($stats['installations'] ?? 0) }}</p>
                                    <p class="w3ins-kpi-label mb-0">Total Installations</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col">
                    <div class="card h-100 mb-0 w3ins-kpi-card">
                        <div class="card-body w3ins-kpi-body">
                            <div class="w3ins-kpi-inner">
                                <span class="w3ins-kpi-ico w3ins-kpi-ico--success" aria-hidden="true"><i class="icon-check"></i></span>
                                <div class="w3ins-kpi-copy">
                                    <p class="w3ins-kpi-value mb-0">{{ number_format($stats['active'] ?? 0) }}</p>
                                    <p class="w3ins-kpi-label mb-0">Active Installations</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col">
                    <div class="card h-100 mb-0 w3ins-kpi-card">
                        <div class="card-body w3ins-kpi-body">
                            <div class="w3ins-kpi-inner">
                                <span class="w3ins-kpi-ico w3ins-kpi-ico--warning" aria-hidden="true"><i class="fa-solid fa-pause"></i></span>
                                <div class="w3ins-kpi-copy">
                                    <p class="w3ins-kpi-value mb-0">{{ number_format($stats['disabled'] ?? 0) }}</p>
                                    <p class="w3ins-kpi-label mb-0">Disabled Installations</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col">
                    <div class="card h-100 mb-0 w3ins-kpi-card">
                        <div class="card-body w3ins-kpi-body">
                            <div class="w3ins-kpi-inner">
                                <span class="w3ins-kpi-ico w3ins-kpi-ico--danger" aria-hidden="true"><i class="icon-trash-2"></i></span>
                                <div class="w3ins-kpi-copy">
                                    <p class="w3ins-kpi-value mb-0">{{ number_format($stats['uninstalled'] ?? 0) }}</p>
                                    <p class="w3ins-kpi-label mb-0">Uninstalled</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col">
                    <div class="card h-100 mb-0 w3ins-kpi-card">
                        <div class="card-body w3ins-kpi-body">
                            <div class="w3ins-kpi-inner">
                                <span class="w3ins-kpi-ico w3ins-kpi-ico--purple" aria-hidden="true"><i class="fa-solid fa-globe"></i></span>
                                <div class="w3ins-kpi-copy">
                                    <p class="w3ins-kpi-value mb-0">{{ number_format($stats['unique_domains'] ?? 0) }}</p>
                                    <p class="w3ins-kpi-label mb-0">Unique Domains</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-xl-12">
                    <div class="card accordion accordion-rounded-stylish accordion-bordered" id="w3ins-search-outer">
                        <div class="accordion-header card-header justify-content-start rounded-lg" data-bs-toggle="collapse" data-bs-target="#w3ins-search-sec" aria-expanded="true">
                            <span class="accordion-header-icon"></span>
                            <h4 class="accordion-header-text m-0">Search Installations</h4>
                            <span class="accordion-header-indicator"></span>
                        </div>
                        <div class="card-body collapse show accordion__body" id="w3ins-search-sec" data-bs-parent="#w3ins-search-outer">
                            <form action="{{ route('admin.appmanager.downloads.installations') }}" method="get">
                                <input type="hidden" name="todo" value="Filter">
                                <div class="row align-items-end">
                                    <div class="mb-3 col-md-6 col-xl-3">
                                        <input type="search" name="q" class="form-control" placeholder="W3App Title / Code" aria-label="W3App title or code" value="{{ request('q') }}">
                                    </div>
                                    <div class="mb-3 col-md-6 col-xl-3">
                                        <select name="w3app_type" class="default-select form-control" aria-label="W3App type">
                                            <option value="">Select W3App Type</option>
                                            <option value="M" @selected(request('w3app_type') === 'M')>Module</option>
                                            <option value="T" @selected(request('w3app_type') === 'T')>Theme</option>
                                            <option value="A" @selected(request('w3app_type') === 'A')>Admin Theme</option>
                                            <option value="S" @selected(request('w3app_type') === 'S')>Solution</option>
                                        </select>
                                    </div>
                                    <div class="mb-3 col-md-6 col-xl-3">
                                        <select name="status" class="default-select form-control" aria-label="Installation status">
                                            <option value="">Select Installation Status</option>
                                            <option value="active" @selected(request('status') === 'active')>Active</option>
                                            <option value="disabled" @selected(request('status') === 'disabled')>Disabled</option>
                                            <option value="uninstalled" @selected(request('status') === 'uninstalled')>Uninstalled</option>
                                        </select>
                                    </div>
                                    <div class="mb-3 col-md-6 col-xl-3">
                                        <select name="version_id" class="default-select form-control" aria-label="Version">
                                            <option value="">Select Version</option>
                                            @foreach ($versions as $ver)
                                                <option value="{{ $ver->id }}" @selected((string) request('version_id') === (string) $ver->id)>{{ $ver->version }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="mb-3 col-md-6 col-xl-3">
                                        <input type="text" name="domain" class="form-control" placeholder="Domain / site key" aria-label="Domain" value="{{ request('domain') }}">
                                    </div>
                                    <div class="mb-3 col-md-6 col-xl-3">
                                        <input type="text" name="installed_from" class="form-control datetimepicker" placeholder="Installed From" aria-label="Installed from" value="{{ request('installed_from') }}" autocomplete="off">
                                    </div>
                                    <div class="mb-3 col-md-6 col-xl-3">
                                        <input type="text" name="installed_to" class="form-control datetimepicker" placeholder="Installed To" aria-label="Installed to" value="{{ request('installed_to') }}" autocomplete="off">
                                    </div>
                                    <div class="mb-3 col-md-6 col-xl-3">
                                        <div class="w3filter-actions">
                                            <input type="submit" name="search" value="Search" class="btn btn-primary">
                                            <a href="{{ route('admin.appmanager.downloads.installations') }}" class="btn btn-danger">Reset</a>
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
                    <div class="card w3apps-list-card">
                        <div class="card-header">
                            <h4 class="card-title">{{ __('appmanager::appmanager.title_installations') }} ({{ $installations->total() }})</h4>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive-md">
                                <table class="table table-responsive-md mb-0 w3apps-table">
                                    <thead>
                                        <tr>
                                            <th><strong>#</strong></th>
                                            <th><strong>W3App</strong></th>
                                            <th><strong>Domain</strong></th>
                                            <th><strong>Type</strong></th>
                                            <th><strong>Version</strong></th>
                                            <th><strong>Status</strong></th>
                                            <th><strong>Installed</strong></th>
                                            <th><strong>Last Checked</strong></th>
                                            <th class="text-center"><strong>Actions</strong></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @include('appmanager::admin.installations.partials.table_rows')
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="card-footer w3dl-table-footer py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <span class="small text-muted">{{ __('appmanager::appmanager.pagination_summary', ['from' => $installations->firstItem() ?? 0, 'to' => $installations->lastItem() ?? 0, 'total' => $installations->total()]) }}</span>
                            {{ $installations->onEachSide(1)->links() }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    
@endsection

