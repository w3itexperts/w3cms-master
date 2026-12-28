@extends('appmanager::admin.layout.w3apps')

@section('w3apps_main')

        <div class="container-fluid w3apps-page w3rr-page" data-w3apps-page="ratings-reviews" data-w3apps-title="{{ $page_title }}">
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
                <div class="col-xl col-md-6">
                    <div class="card h-100 mb-0 w3rr-kpi-card">
                        <div class="card-body w3rr-kpi-body">
                            <div class="w3rr-kpi-inner">
                                <span class="w3rr-kpi-ico w3rr-kpi-ico--star" aria-hidden="true"><i class="fa-solid fa-star"></i></span>
                                <div class="w3rr-kpi-copy">
                                    <div class="w3rr-kpi-top">
                                        <p class="w3rr-kpi-value">{{ $stats['avg_rating'] ?? '0.0' }} / 5</p>
                                        <span class="w3rr-kpi-delta w3rr-kpi-delta--up">↑ +0.2</span>
                                    </div>
                                    <p class="w3rr-kpi-label">Average Rating</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl col-md-6">
                    <div class="card h-100 mb-0 w3rr-kpi-card">
                        <div class="card-body w3rr-kpi-body">
                            <div class="w3rr-kpi-inner">
                                <span class="w3rr-kpi-ico w3rr-kpi-ico--info" aria-hidden="true"><i class="fa-solid fa-users"></i></span>
                                <div class="w3rr-kpi-copy">
                                    <div class="w3rr-kpi-top">
                                        <p class="w3rr-kpi-value">{{ number_format($stats['total'] ?? 0) }}</p>
                                        <span class="w3rr-kpi-delta w3rr-kpi-delta--up">↑ +12.4%</span>
                                    </div>
                                    <p class="w3rr-kpi-label">Total Reviews</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl col-md-6">
                    <div class="card h-100 mb-0 w3rr-kpi-card">
                        <div class="card-body w3rr-kpi-body">
                            <div class="w3rr-kpi-inner">
                                <span class="w3rr-kpi-ico w3rr-kpi-ico--success" aria-hidden="true"><i class="fa-solid fa-thumbs-up"></i></span>
                                <div class="w3rr-kpi-copy">
                                    <div class="w3rr-kpi-top">
                                        <p class="w3rr-kpi-value">{{ number_format($stats['approved'] ?? 0) }}</p>
                                        <span class="w3rr-kpi-delta w3rr-kpi-delta--muted">88.3%</span>
                                    </div>
                                    <p class="w3rr-kpi-label">Approved</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl col-md-6">
                    <div class="card h-100 mb-0 w3rr-kpi-card">
                        <div class="card-body w3rr-kpi-body">
                            <div class="w3rr-kpi-inner">
                                <span class="w3rr-kpi-ico w3rr-kpi-ico--warning" aria-hidden="true"><i class="icon-clock"></i></span>
                                <div class="w3rr-kpi-copy">
                                    <div class="w3rr-kpi-top">
                                        <p class="w3rr-kpi-value">{{ number_format($stats['pending'] ?? 0) }}</p>
                                        <span class="w3rr-kpi-delta w3rr-kpi-delta--muted">7.9%</span>
                                    </div>
                                    <p class="w3rr-kpi-label">Pending</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl col-md-6">
                    <div class="card h-100 mb-0 w3rr-kpi-card">
                        <div class="card-body w3rr-kpi-body">
                            <div class="w3rr-kpi-inner">
                                <span class="w3rr-kpi-ico w3rr-kpi-ico--danger" aria-hidden="true"><i class="fa-solid fa-thumbs-down"></i></span>
                                <div class="w3rr-kpi-copy">
                                    <div class="w3rr-kpi-top">
                                        <p class="w3rr-kpi-value">{{ number_format($stats['rejected'] ?? 0) }}</p>
                                        <span class="w3rr-kpi-delta w3rr-kpi-delta--down">3.8%</span>
                                    </div>
                                    <p class="w3rr-kpi-label">Rejected</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-xl-12">
                    <div class="card accordion accordion-rounded-stylish accordion-bordered" id="w3rr-search-outer">
                        <div class="accordion-header card-header justify-content-start rounded-lg" data-bs-toggle="collapse" data-bs-target="#w3rr-search-sec" aria-expanded="true">
                            <span class="accordion-header-icon"></span>
                            <h4 class="accordion-header-text m-0">Search Reviews</h4>
                            <span class="accordion-header-indicator"></span>
                        </div>
                        <div class="card-body collapse show accordion__body" id="w3rr-search-sec" data-bs-parent="#w3rr-search-outer">
                            <form action="{{ route('admin.appmanager.reviews.index') }}" method="get">
                                <input type="hidden" name="todo" value="Filter">
                                <div class="row align-items-end">
                                    <div class="mb-3 col-md-12 col-xl-4">
                                        <label class="form-label">Search Reviews</label>
                                        <div class="w3rr-search-q">
                                            <input type="search" name="q" class="form-control" placeholder="Search by reviewer, comment, keywords…" aria-label="Search reviews" value="{{ request('q') }}">
                                            <i class="fa-solid fa-magnifying-glass"></i>
                                        </div>
                                    </div>
                                    <div class="mb-3 col-md-6 col-xl">
                                        <label class="form-label">Select Rating</label>
                                        <select name="rating" class="default-select form-control" aria-label="Select Rating">
                                            <option value="">All Ratings</option>
                                            <option value="5">5 Stars</option>
                                            <option value="4">4 Stars</option>
                                            <option value="3">3 Stars</option>
                                            <option value="2">2 Stars</option>
                                            <option value="1">1 Star</option>
                                        </select>
                                    </div>
                                    <div class="mb-3 col-md-6 col-xl">
                                        <label class="form-label">Select Status</label>
                                        <select name="status" class="default-select form-control" aria-label="Select Status">
                                            <option value="">All Status</option>
                                            <option value="1">Approved</option>
                                            <option value="2">Pending</option>
                                            <option value="3">Rejected</option>
                                            <option value="4">Hidden</option>
                                        </select>
                                    </div>
                                    <div class="mb-3 col-md-6 col-xl">
                                        <label class="form-label">From Date</label>
                                        <div class="w3rr-date">
                                            <input type="text" name="from" class="form-control" placeholder="dd/mm/yyyy" aria-label="From Date" value="" autocomplete="off">
                                            <i class="icon-calendar"></i>
                                        </div>
                                    </div>
                                    <div class="mb-3 col-md-6 col-xl">
                                        <label class="form-label">To Date</label>
                                        <div class="w3rr-date">
                                            <input type="text" name="to" class="form-control" placeholder="dd/mm/yyyy" aria-label="To Date" value="" autocomplete="off">
                                            <i class="icon-calendar"></i>
                                        </div>
                                    </div>
                                    <div class="mb-3 col-md-6 col-xl-auto">
                                        <div class="w3filter-actions">
                                            <input type="submit" name="search" value="Search" class="btn btn-primary">
                                            <a href="{{ route('admin.appmanager.reviews.index') }}" class="btn btn-danger">Reset</a>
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
                            <h4 class="card-title">{{ __('appmanager::appmanager.title_ratings_reviews') }} ({{ $reviews->total() }})</h4>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive-md">
                                <table class="table table-responsive-md mb-0 w3apps-table">
                                    <thead>
                                        <tr>
                                            <th><input type="checkbox" class="form-check-input" aria-label="Select all"></th>
                                            <th><strong>S.No.</strong></th>
                                            <th><strong>Reviewer</strong></th>
                                            <th><strong>Rating</strong></th>
                                            <th><strong>Review Comment</strong></th>
                                            <th><strong>Date</strong></th>
                                            <th><strong>Status</strong></th>
                                            <th class="text-center"><strong>Action</strong></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                    @include('appmanager::admin.reviews.partials.table_rows')
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="card-footer w3dl-table-footer py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <span class="small text-muted">{{ __('appmanager::appmanager.pagination_summary', ['from' => $reviews->firstItem() ?? 0, 'to' => $reviews->lastItem() ?? 0, 'total' => $reviews->total()]) }}</span>
                            {{ $reviews->onEachSide(1)->links() }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    
@endsection

