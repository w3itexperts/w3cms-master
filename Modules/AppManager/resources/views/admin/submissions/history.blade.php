@extends('appmanager::admin.layout.w3apps')

@section('w3apps_main')

        <div class="container-fluid w3apps-page w3hist-page" data-w3apps-page="submission-history" data-w3apps-title="{{ $page_title }}">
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
                        <li class="breadcrumb-item active"><a href="javascript:void(0)">{{ $breadcrumb_active ?? $page_title }}</a></li>
                    </ol>
                </div>
            </div>


            <div class="row g-3 mb-3 align-items-stretch">
                <div class="col-xl col-md-4 col-sm-6">
                    <div class="card h-100 mb-0 w3hist-kpi-card">
                        <div class="card-body w3hist-kpi-body">
                            <div class="w3hist-kpi-inner">
                                <span class="w3hist-kpi-ico w3hist-kpi-ico--purple" aria-hidden="true"><i class="icon-layers"></i></span>
                                <div class="w3hist-kpi-copy">
                                    <p class="w3hist-kpi-label">Total Reviews</p>
                                    <p class="w3hist-kpi-value">{{ $stats['total'] ?? 0 }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl col-md-4 col-sm-6">
                    <div class="card h-100 mb-0 w3hist-kpi-card">
                        <div class="card-body w3hist-kpi-body">
                            <div class="w3hist-kpi-inner">
                                <span class="w3hist-kpi-ico w3hist-kpi-ico--success" aria-hidden="true"><i class="icon-check"></i></span>
                                <div class="w3hist-kpi-copy">
                                    <p class="w3hist-kpi-label">Approved</p>
                                    <p class="w3hist-kpi-value">{{ $stats['approved'] ?? 0 }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl col-md-4 col-sm-6">
                    <div class="card h-100 mb-0 w3hist-kpi-card">
                        <div class="card-body w3hist-kpi-body">
                            <div class="w3hist-kpi-inner">
                                <span class="w3hist-kpi-ico w3hist-kpi-ico--danger" aria-hidden="true"><i class="icon-close"></i></span>
                                <div class="w3hist-kpi-copy">
                                    <p class="w3hist-kpi-label">Rejected</p>
                                    <p class="w3hist-kpi-value">{{ $stats['rejected'] ?? 0 }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl col-md-4 col-sm-6">
                    <div class="card h-100 mb-0 w3hist-kpi-card">
                        <div class="card-body w3hist-kpi-body">
                            <div class="w3hist-kpi-inner">
                                <span class="w3hist-kpi-ico w3hist-kpi-ico--info" aria-hidden="true"><i class="fa-solid fa-rotate"></i></span>
                                <div class="w3hist-kpi-copy">
                                    <p class="w3hist-kpi-label">Requested Changes</p>
                                    <p class="w3hist-kpi-value">{{ $stats['changes'] ?? 0 }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl col-md-4 col-sm-6">
                    <div class="card h-100 mb-0 w3hist-kpi-card">
                        <div class="card-body w3hist-kpi-body">
                            <div class="w3hist-kpi-inner">
                                <span class="w3hist-kpi-ico w3hist-kpi-ico--warning" aria-hidden="true"><i class="icon-clock"></i></span>
                                <div class="w3hist-kpi-copy">
                                    <p class="w3hist-kpi-label">Pending</p>
                                    <p class="w3hist-kpi-value">{{ $stats['pending'] ?? 0 }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-xl-12">
                    <div class="card accordion accordion-rounded-stylish accordion-bordered" id="w3hist-search-outer">
                        <div class="accordion-header card-header justify-content-start rounded-lg" data-bs-toggle="collapse" data-bs-target="#w3hist-search-sec" aria-expanded="true">
                            <span class="accordion-header-icon"></span>
                            <h4 class="accordion-header-text m-0">Search Review Records</h4>
                            <span class="accordion-header-indicator"></span>
                        </div>
                        <div class="card-body collapse show accordion__body" id="w3hist-search-sec" data-bs-parent="#w3hist-search-outer">
                            <form action="{{ route('admin.appmanager.submissions.history') }}" method="get">
                                <input type="hidden" name="todo" value="Filter">
                                <div class="row">
                                    <div class="mb-3 col-md-12 col-xl-4">
                                        <label class="form-label">Search</label>
                                        <div class="w3hist-search-q">
                                            <input type="search" name="q" class="form-control" placeholder="Search by title, code, author or keywords…" aria-label="Search review records" value="">
                                            <i class="fa-solid fa-magnifying-glass"></i>
                                        </div>
                                    </div>
                                    <div class="mb-3 col-md-6 col-xl-2">
                                        <label class="form-label">Select Product Type</label>
                                        <select name="type" class="default-select form-control" aria-label="Select Product Type">
                                            <option value="">All Types</option>
                                            <option value="A">Admin Theme</option>
                                            <option value="T">Theme</option>
                                            <option value="M">Module</option>
                                            <option value="S">Solution</option>
                                        </select>
                                    </div>
                                    <div class="mb-3 col-md-6 col-xl-2">
                                        <label class="form-label">Select Review Status</label>
                                        <select name="review_status" class="default-select form-control" aria-label="Select Review Status">
                                            <option value="">All Status</option>
                                            <option value="1">Pending</option>
                                            <option value="2">In Review</option>
                                            <option value="3">Approved</option>
                                            <option value="4">Rejected</option>
                                            <option value="5">Changes Requested</option>
                                        </select>
                                    </div>
                                    <div class="mb-3 col-md-6 col-xl-2">
                                        <label class="form-label">Select Reviewer</label>
                                        {{-- Reviewer filter: no reviewer name source in schema (reviewer_id only); omit until user list is wired. --}}
                                    </div>
                                </div>
                                <div class="row align-items-end">
                                    <div class="mb-3 col-md-3">
                                        <label class="form-label">Reviewed From</label>
                                        <div class="w3hist-date">
                                            <input type="text" name="from" class="form-control" placeholder="dd/mm/yyyy" aria-label="Reviewed From" value="" autocomplete="off">
                                            <i class="icon-calendar"></i>
                                        </div>
                                    </div>
                                    <div class="mb-3 col-md-3">
                                        <label class="form-label">Reviewed To</label>
                                        <div class="w3hist-date">
                                            <input type="text" name="to" class="form-control" placeholder="dd/mm/yyyy" aria-label="Reviewed To" value="" autocomplete="off">
                                            <i class="icon-calendar"></i>
                                        </div>
                                    </div>
                                    <div class="mb-3 col-md-3">
                                        <label class="form-label">Author</label>
                                        <select name="author" class="default-select form-control" aria-label="Select Author">
                                            <option value="">All Authors</option>
                                            @foreach ($authors as $author)
                                                <option value="{{ $author->id }}" @selected((string) request('author') === (string) $author->id)>{{ $author->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="mb-3 col-md-3">
                                        <div class="w3filter-actions">
                                            <input type="submit" name="search" value="Search" class="btn btn-primary">
                                            <a href="{{ route('admin.appmanager.submissions.history') }}" class="btn btn-danger">Reset</a>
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
                            <h4 class="card-title"><i class="icon-menu me-2"></i>{{ __('appmanager::appmanager.title_submission_history') }} ({{ $submissions->total() }})</h4>
                            <div class="d-flex align-items-center gap-2">
                                <button type="button" class="btn btn-light" disabled title="{{ __('appmanager::appmanager.export_coming_soon') }}">
                                    <i class="fa-solid fa-download me-1"></i> {{ __('appmanager::appmanager.export') }}
                                </button>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-responsive-md mb-0 w3apps-table">
                                    <thead>
                                        <tr>
                                            <th><strong>S.No.</strong></th>
                                            <th><strong>Submission / Product</strong></th>
                                            <th><strong>Type</strong></th>
                                            <th><strong>Version</strong></th>
                                            <th><strong>Author</strong></th>
                                            <th><strong>Review Status</strong></th>
                                            <th><strong>Reviewer</strong></th>
                                            <th><strong>Review Date</strong></th>
                                            <th><strong>Review Notes</strong></th>
                                            <th class="text-center"><strong>Action</strong></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                    @include('appmanager::admin.submissions.partials.history_rows')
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

