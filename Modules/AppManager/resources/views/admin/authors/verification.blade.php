@extends('appmanager::admin.layout.w3apps')

@section('w3apps_main')

        <div class="container-fluid w3apps-page w3av-page" data-w3apps-page="author-verification" data-w3apps-title="{{ $page_title }}">
                        <div class="row page-titles mx-0 mb-3">
                <div class="col-sm-6 p-0">
                    <div class="welcome-text">
                        <h4>{{ $page_title }}</h4>
                        <p class="mb-0">{{ $page_tagline }}</p>
                    </div>
                </div>
                <div class="col-sm-6 p-0 justify-content-sm-end mt-2 mt-sm-0 d-flex">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('admin.appmanager.w3apps.index') }}">{{ __('appmanager::appmanager.breadcrumb_w3apps') }}</a></li>
                        <li class="breadcrumb-item active"><a href="javascript:void(0)">{{ $breadcrumb_active ?? $page_title }}</a></li>
                    </ol>
                </div>
            </div>


            <div class="row g-3 mb-3 align-items-stretch">
                <div class="col-xl-3 col-md-6">
                    <div class="card h-100 mb-0 w3av-kpi-card">
                        <div class="card-body w3av-kpi-body">
                            <div class="w3av-kpi-inner">
                                <span class="w3av-kpi-ico w3av-kpi-ico--info" aria-hidden="true"><i class="fa-solid fa-users"></i></span>
                                <div>
                                    <p class="w3av-kpi-value">{{ $stats['total'] ?? 0 }}</p>
                                    <p class="w3av-kpi-label">Total Authors</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6">
                    <div class="card h-100 mb-0 w3av-kpi-card">
                        <div class="card-body w3av-kpi-body">
                            <div class="w3av-kpi-inner">
                                <span class="w3av-kpi-ico w3av-kpi-ico--success" aria-hidden="true"><i class="fa-solid fa-check"></i></span>
                                <div>
                                    <p class="w3av-kpi-value">{{ $stats['verified'] ?? 0 }}</p>
                                    <p class="w3av-kpi-label">Verified</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6">
                    <div class="card h-100 mb-0 w3av-kpi-card">
                        <div class="card-body w3av-kpi-body">
                            <div class="w3av-kpi-inner">
                                <span class="w3av-kpi-ico w3av-kpi-ico--warning" aria-hidden="true"><i class="icon-clock"></i></span>
                                <div>
                                    <p class="w3av-kpi-value">{{ $stats['pending'] ?? 0 }}</p>
                                    <p class="w3av-kpi-label">Pending</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6">
                    <div class="card h-100 mb-0 w3av-kpi-card">
                        <div class="card-body w3av-kpi-body">
                            <div class="w3av-kpi-inner">
                                <span class="w3av-kpi-ico w3av-kpi-ico--danger" aria-hidden="true"><i class="fa-solid fa-xmark"></i></span>
                                <div>
                                    <p class="w3av-kpi-value">{{ $stats['rejected'] ?? 0 }}</p>
                                    <p class="w3av-kpi-label">Rejected</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-xl-12">
                    <div class="card accordion accordion-rounded-stylish accordion-bordered" id="w3av-search-outer">
                        <div class="accordion-header card-header justify-content-start rounded-lg" data-bs-toggle="collapse" data-bs-target="#w3av-search-sec" aria-expanded="true">
                            <span class="accordion-header-icon"></span>
                            <h4 class="accordion-header-text m-0">Search Authors</h4>
                            <span class="accordion-header-indicator"></span>
                        </div>
                        <div class="card-body collapse show accordion__body" id="w3av-search-sec" data-bs-parent="#w3av-search-outer">
                            <form action="{{ route('admin.appmanager.authors.verification') }}" method="get">
                                <input type="hidden" name="todo" value="Filter">
                                <div class="row align-items-end">
                                    <div class="mb-3 col-md-6 col-xl">
                                        <input type="search" name="q" class="form-control" placeholder="Search author by name, email or company…" aria-label="Search authors" value="{{ request('q') }}">
                                    </div>
                                    <div class="mb-3 col-md-6 col-xl">
                                        <select name="verification_status" class="default-select form-control" aria-label="Verification status">
                                            <option value="">All Verification Status</option>
                                            <option value="pending" @selected(request('verification_status') === 'pending')>Pending</option>
                                            <option value="verified" @selected(request('verification_status') === 'verified')>Verified</option>
                                            <option value="rejected" @selected(request('verification_status') === 'rejected')>Rejected</option>
                                        </select>
                                    </div>
                                    <div class="mb-3 col-md-6 col-xl">
                                        <select name="author_type" class="default-select form-control" aria-label="Author type">
                                            <option value="">All Author Types</option>
                                            <option value="individual">Individual</option>
                                            <option value="company">Company</option>
                                            <option value="w3cms">W3CMS</option>
                                        </select>
                                    </div>
                                    <div class="mb-3 col-md-6 col-xl-auto">
                                        <div class="w3filter-actions">
                                            <input type="submit" name="search" value="Search" class="btn btn-primary">
                                            <a href="{{ route('admin.appmanager.authors.verification') }}" class="btn btn-danger">Reset</a>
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
                            <h4 class="card-title">{{ __('appmanager::appmanager.title_author_verification') }} ({{ $authors->total() }})</h4>
                            <div class="d-flex align-items-center gap-2">
                                <select class="default-select form-control w3c-bulk" id="w3avBulk" aria-label="Bulk actions">
                                    <option value="">Bulk Actions</option>
                                    <option value="approve">Approve</option>
                                    <option value="reject">Reject</option>
                                    <option value="pending">Mark pending</option>
                                    <option value="active">Set active</option>
                                    <option value="inactive">Set inactive</option>
                                </select>
                                <button type="button" class="btn btn-light w3c-apply" id="w3avApply">Apply</button>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive-md">
                                <table class="table table-responsive-md mb-0 w3apps-table">
                                    <thead>
                                        <tr>
                                            <th><input type="checkbox" class="form-check-input" id="w3avSelectAll" aria-label="Select all"></th>
                                            <th><strong>S.No.</strong></th>
                                            <th><strong>Author</strong></th>
                                            <th><strong>Company / Organization</strong></th>
                                            <th><strong>Author Type</strong></th>
                                            <th><strong>Verification Status</strong></th>
                                            <th><strong>Status</strong></th>
                                            <th class="text-center"><strong>Actions</strong></th>
                                        </tr>
                                    </thead>
                                    <tbody>
@include('appmanager::admin.authors.partials.verification_table_rows')
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="card-footer w3dl-table-footer py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <span class="small text-muted">{{ __('appmanager::appmanager.pagination_summary', ['from' => $authors->firstItem() ?? 0, 'to' => $authors->lastItem() ?? 0, 'total' => $authors->total()]) }}</span>
                            {{ $authors->onEachSide(1)->links() }}
                        </div>
                    </div>
                </div>
            </div>
        </div>

@endsection
