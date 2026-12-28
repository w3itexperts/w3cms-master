@extends('appmanager::admin.layout.w3apps')

@section('w3apps_main')


        <div class="container-fluid w3apps-page" data-w3apps-page="versions" data-w3apps-title="{{ $page_title }}">

                        <div class="row page-titles mx-0 mb-3">
                <div class="col-sm-6 p-0">
                    <div class="welcome-text">
                        <h4>{{ $page_title }}</h4>
                        <p class="mb-0">{{ $page_tagline }}</p>
                    </div>
                </div>
                <div class="col-sm-6 p-0 justify-content-sm-end mt-2 mt-sm-0 d-flex">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('admin.appmanager.dashboard.index') }}">{{ __('appmanager::appmanager.title_w3apps') }}</a></li>
                        <li class="breadcrumb-item active"><a href="javascript:void(0)">{{ $breadcrumb_active ?? $page_title }}</a></li>
                    </ol>
                </div>
            </div>


            @php
                $hasVersionFilters = collect(['q', 'w3app_id', 'release_type', 'development_status', 'release_status', 'released_from', 'released_to'])
                    ->contains(fn ($key) => filled(request($key)));
            @endphp
            <div class="row">
                <div class="col-xl-12">
                    <div class="card accordion accordion-rounded-stylish accordion-bordered" id="w3ver-search-outer">
                        <div class="accordion-header card-header justify-content-start rounded-lg{{ $hasVersionFilters ? '' : ' collapsed' }}" data-bs-toggle="collapse" data-bs-target="#w3ver-search-sec">
                            <span class="accordion-header-icon"></span>
                            <h4 class="accordion-header-text m-0">Search Versions</h4>
                            <span class="accordion-header-indicator"></span>
                        </div>
                        <div class="card-body collapse accordion__body{{ $hasVersionFilters ? ' show' : '' }}" id="w3ver-search-sec" data-bs-parent="#w3ver-search-outer">
                            <form action="{{ route('admin.appmanager.versions.index') }}" method="get">
                                <div class="row align-items-end">
                                    <div class="mb-3 col-md-6 col-xl-3">
                                        <input type="search" name="q" class="form-control" placeholder="Search by version, W3App, changelog..." aria-label="Search versions" value="{{ request('q') }}">
                                    </div>
                                    <div class="mb-3 col-md-6 col-xl">
                                        <select name="w3app_id" class="default-select form-control" aria-label="Select W3App">
                                            <option value="">Select W3App</option>
                                            @foreach ($w3apps as $w3app)
                                                <option value="{{ $w3app->id }}" @selected((string) request('w3app_id') === (string) $w3app->id)>{{ $w3app->title }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="mb-3 col-md-6 col-xl">
                                        <select name="release_type" class="default-select form-control" aria-label="Select Release Type">
                                            <option value="">Select Release Type</option>
                                            <option value="major" @selected(request('release_type') === 'major')>Major</option>
                                            <option value="minor" @selected(request('release_type') === 'minor')>Minor</option>
                                            <option value="patch" @selected(request('release_type') === 'patch')>Patch</option>
                                        </select>
                                    </div>
                                    <div class="mb-3 col-md-6 col-xl">
                                        <select name="development_status" class="default-select form-control" aria-label="Select Development Status">
                                            <option value="">Select Development Status</option>
                                            <option value="P" @selected(request('development_status') === 'P')>Planning Mode</option>
                                            <option value="D" @selected(request('development_status') === 'D')>Development Mode</option>
                                            <option value="TM" @selected(request('development_status') === 'TM')>Testing Mode</option>
                                            <option value="L" @selected(request('development_status') === 'L')>Live</option>
                                        </select>
                                    </div>
                                    <div class="mb-3 col-md-6 col-xl">
                                        <select name="release_status" class="default-select form-control" aria-label="Select Release Status">
                                            <option value="">Select Release Status</option>
                                            <option value="1" @selected((string) request('release_status') === '1')>Published</option>
                                            <option value="2" @selected((string) request('release_status') === '2')>Draft</option>
                                            <option value="3" @selected((string) request('release_status') === '3')>Review</option>
                                            <option value="4" @selected((string) request('release_status') === '4')>Approved</option>
                                            <option value="5" @selected((string) request('release_status') === '5')>Rejected</option>
                                        </select>
                                    </div>
                                    <div class="mb-3 col-md-6 col-xl">
                                        <input type="text" name="released_from" class="form-control datetimepicker" placeholder="From Date" aria-label="From Date" value="{{ request('released_from') }}" autocomplete="off">
                                    </div>
                                    <div class="mb-3 col-md-6 col-xl">
                                        <input type="text" name="released_to" class="form-control datetimepicker" placeholder="To Date" aria-label="To Date" value="{{ request('released_to') }}" autocomplete="off">
                                    </div>
                                    <div class="mb-3 col-md-6 col-xl-auto">
                                        <div class="w3filter-actions">
                                            <button type="submit" name="search" value="1" class="btn btn-primary">Search</button>
                                            <a href="{{ route('admin.appmanager.versions.index') }}" class="btn btn-danger">Reset</a>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card w3ver-mgmt-card">
                <div class="card-body">
                    <div class="w3ver-hero d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
                        <div class="d-flex align-items-start gap-3">
                            <div class="w3ver-hero-icon" aria-hidden="true"><i class="icon-box"></i></div>
                            <div>
                                <h4 class="mb-1">Versions Management</h4>
                                <p class="text-muted mb-0">List and manage all versions of W3Apps. Upload new versions, set release type and control their status.</p>
                            </div>
                        </div>
                        <a href="{{ route('admin.appmanager.versions.create') }}" class="btn btn-primary flex-shrink-0"><i class="icon-plus"></i> Add New Version</a>
                    </div>

                    <div class="table-responsive w3ver-table-wrap">
                        <table class="table table-responsive-lg mb-0 w3ver-table align-middle">
                            <thead>
                                <tr>
                                    <th class="w3ver-col-check"><input type="checkbox" class="form-check-input" aria-label="Select all"></th>
                                    <th><strong>S.No.</strong></th>
                                    <th><strong>W3App</strong></th>
                                    <th><strong>Version</strong></th>
                                    <th><strong>Release Type</strong></th>
                                    <th><strong>Development Status</strong></th>
                                    <th><strong>Release Status</strong></th>
                                    <th><strong>Release Date</strong></th>
                                    <th><strong>Package File</strong></th>
                                    <th><strong>Note</strong></th>
                                    <th class="text-center"><strong>Actions</strong></th>
                                </tr>
                            </thead>
                            <tbody>
@include('appmanager::admin.versions.partials.table_rows')
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card-footer d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <span class="w3c-entries">{{ __('appmanager::appmanager.pagination_summary', ['from' => $versions->firstItem() ?? 0, 'to' => $versions->lastItem() ?? 0, 'total' => $versions->total()]) }}</span>
                    {{ $versions->onEachSide(1)->links() }}
                </div>
            </div>
    
        </div>
    
@endsection

