@extends('appmanager::admin.layout.w3apps')

@section('w3apps_main')

        <div class="container-fluid w3apps-page w3pend-page" data-w3apps-page="submissions-pending" data-w3apps-title="{{ $page_title }}">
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


            <div class="row g-3 mb-3 align-items-stretch">
                <div class="col-xl col-md-6">
                    <div class="card h-100 mb-0 w3pend-kpi-card">
                        <div class="card-body w3pend-kpi-body">
                            <div class="w3pend-kpi-inner">
                                <span class="w3pend-kpi-ico w3pend-kpi-ico--warning" aria-hidden="true"><i class="icon-clock"></i></span>
                                <p class="w3pend-kpi-value">{{ $stats['pending'] ?? 0 }}</p>
                                <p class="w3pend-kpi-label">Pending Review</p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl col-md-6">
                    <div class="card h-100 mb-0 w3pend-kpi-card">
                        <div class="card-body w3pend-kpi-body">
                            <div class="w3pend-kpi-inner">
                                <span class="w3pend-kpi-ico w3pend-kpi-ico--success" aria-hidden="true"><i class="icon-check"></i></span>
                                <p class="w3pend-kpi-value">{{ $stats['approved_month'] ?? 0 }}</p>
                                <p class="w3pend-kpi-label">Approved This Month</p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl col-md-6">
                    <div class="card h-100 mb-0 w3pend-kpi-card">
                        <div class="card-body w3pend-kpi-body">
                            <div class="w3pend-kpi-inner">
                                <span class="w3pend-kpi-ico w3pend-kpi-ico--danger" aria-hidden="true"><i class="icon-close"></i></span>
                                <p class="w3pend-kpi-value">{{ $stats['rejected_month'] ?? 0 }}</p>
                                <p class="w3pend-kpi-label">Rejected This Month</p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl col-md-6">
                    <div class="card h-100 mb-0 w3pend-kpi-card">
                        <div class="card-body w3pend-kpi-body">
                            <div class="w3pend-kpi-inner">
                                <span class="w3pend-kpi-ico w3pend-kpi-ico--purple" aria-hidden="true"><i class="icon-layers"></i></span>
                                <p class="w3pend-kpi-value">{{ $stats['total'] ?? 0 }}</p>
                                <p class="w3pend-kpi-label">Total Submissions</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-xl-12">
                    <div class="card accordion accordion-rounded-stylish accordion-bordered" id="w3pend-search-outer">
                        <div class="accordion-header card-header justify-content-start rounded-lg" data-bs-toggle="collapse" data-bs-target="#w3pend-search-sec" aria-expanded="true">
                            <span class="accordion-header-icon"></span>
                            <h4 class="accordion-header-text m-0">Search Submissions</h4>
                            <span class="accordion-header-indicator"></span>
                        </div>
                        <div class="card-body collapse show accordion__body" id="w3pend-search-sec" data-bs-parent="#w3pend-search-outer">
                            <form action="{{ route('admin.appmanager.submissions.pending') }}" method="get">
                                <input type="hidden" name="todo" value="Filter">
                                <div class="row">
                                    <div class="mb-3 col-md-4 col-xl">
                                        <input type="search" name="q" class="form-control" placeholder="Search title, code, author or keywords…" aria-label="Search submissions" value="{{ request('q') }}">
                                    </div>
                                    <div class="mb-3 col-md-4 col-xl">
                                        <select name="type" class="default-select form-control" aria-label="Select Type">
                                            <option value="">All Types</option>
                                            <option value="A">Admin Theme</option>
                                            <option value="T">Theme</option>
                                            <option value="M">Module</option>
                                            <option value="S">Solution</option>
                                        </select>
                                    </div>
                                    <div class="mb-3 col-md-4 col-xl">
                                        <select name="review_status" class="default-select form-control" aria-label="Select Review Status">
                                            <option value="1" selected>Pending</option>
                                            <option value="">All Status</option>
                                            <option value="2">In Review</option>
                                            <option value="3">Approved</option>
                                            <option value="4">Rejected</option>
                                            <option value="5">Changes Requested</option>
                                        </select>
                                    </div>
                                    <div class="mb-3 col-md-4 col-xl">
                                        <select name="author" class="default-select form-control" aria-label="Select Author">
                                            <option value="">All Authors</option>
                                            @foreach ($authors as $author)
                                                <option value="{{ $author->id }}" @selected((string) request('author') === (string) $author->id)>{{ $author->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="row align-items-end">
                                    <div class="mb-3 col-md-3">
                                        <label class="form-label">Submitted From</label>
                                        <input type="text" name="from" class="form-control" placeholder="dd/mm/yyyy" aria-label="Submitted From" value="" autocomplete="off">
                                    </div>
                                    <div class="mb-3 col-md-3">
                                        <label class="form-label">Submitted To</label>
                                        <input type="text" name="to" class="form-control" placeholder="dd/mm/yyyy" aria-label="Submitted To" value="" autocomplete="off">
                                    </div>
                                    <div class="mb-3 col-md-3">
                                        <label class="form-label">Keywords</label>
                                        <input type="text" name="keywords" class="form-control" placeholder="Enter keywords…" value="">
                                    </div>
                                    <div class="mb-3 col-md-3">
                                        <div class="w3filter-actions">
                                            <input type="submit" name="search" value="Search" class="btn btn-primary">
                                            <a href="{{ route('admin.appmanager.submissions.pending') }}" class="btn btn-danger">Reset</a>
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
                            <h4 class="card-title">{{ __('appmanager::appmanager.title_pending_submissions') }} ({{ $submissions->total() }})</h4>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-responsive-md mb-0 w3apps-table">
                                    <thead>
                                        <tr>
                                            <th><input type="checkbox" class="form-check-input" aria-label="Select all"></th>
                                            <th><strong>S.No.</strong></th>
                                            <th class="w3c-preview"><strong>Preview</strong></th>
                                            <th><strong>Title &amp; Code</strong></th>
                                            <th><strong>Type</strong></th>
                                            <th><strong>Version</strong></th>
                                            <th><strong>Author</strong></th>
                                            <th><strong>Submitted On</strong></th>
                                            <th><strong>Priority</strong></th>
                                            <th><strong>Status</strong></th>
                                            <th class="text-center"><strong>Action</strong></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                    @include('appmanager::admin.submissions.partials.table_rows', ['showQuickActions' => true])
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="card-footer w3dl-table-footer py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <span class="small text-muted">{{ __('appmanager::appmanager.pagination_summary', ['from' => $submissions->firstItem() ?? 0, 'to' => $submissions->lastItem() ?? 0, 'total' => $submissions->total()]) }}</span>
                            {{ $submissions->onEachSide(1)->links() }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    
@endsection

