@php
    $listTitle = $listTitle ?? __('appmanager::appmanager.title_all_w3apps');
    $hasCatalogFilters = collect(['title', 'author_id', 'type', 'status', 'launching_date_from', 'launching_date_to', 'keywords', 'feature_tags'])
        ->contains(fn ($key) => filled(request($key)));
@endphp
<div class="row">
    <div class="col-xl-12">
        <div class="card accordion accordion-rounded-stylish accordion-bordered" id="search-sec-outer">
            <div class="accordion-header card-header justify-content-start rounded-lg{{ $hasCatalogFilters ? '' : ' collapsed' }}" data-bs-toggle="collapse" data-bs-target="#rounded-search-sec">
                <span class="accordion-header-icon"></span>
                <h4 class="accordion-header-text m-0">{{ __('appmanager::appmanager.search_w3apps') }}</h4>
                <span class="accordion-header-indicator"></span>
            </div>
            <div class="card-body collapse accordion__body{{ $hasCatalogFilters ? ' show' : '' }}" id="rounded-search-sec" data-bs-parent="#search-sec-outer">
                <form method="get" action="{{ url()->current() }}" id="w3appSearchForm">
                    <input type="hidden" name="per_page" value="{{ $perPage }}">
                    <div class="row align-items-end">
                        <div class="mb-3 col-md-6 col-xl-2">
                            <input type="search" name="title" id="title" class="form-control" placeholder="{{ __('appmanager::appmanager.search_title_keywords_tags') }}" title="{{ __('appmanager::appmanager.search_title_keywords_tags') }}" value="{{ old('title', request('title')) }}">
                        </div>
                        <div class="mb-3 col-md-6 col-xl-2">
                            <select name="author_id" id="author_id" class="default-select form-control">
                                <option value="">{{ __('appmanager::appmanager.select_author') }}</option>
                                @foreach ($authors as $author)
                                    <option value="{{ $author->id }}" @selected((string) request('author_id') === (string) $author->id)>{{ $author->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        @if (empty($hideTypeFilter))
                            <div class="mb-3 col-md-6 col-xl">
                                <select name="type" id="type" class="default-select form-control">
                                    <option value="">{{ __('appmanager::appmanager.select_type') }}</option>
                                    @foreach (config('appmanager.w3app_types', []) as $code => $label)
                                        <option value="{{ $code }}" @selected(request('type') === $code)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                        <div class="mb-3 col-md-6 col-xl">
                            <select name="status" id="status" class="default-select form-control">
                                <option value="">{{ __('appmanager::appmanager.select_status') }}</option>
                                @foreach (config('appmanager.w3app_status', []) as $code => $label)
                                    <option value="{{ $code }}" @selected(request('status') === $code)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3 col-md-6 col-xl-2">
                            <input type="text" name="launching_date_from" id="launching_date_from" class="form-control datetimepicker" placeholder="From Date" value="{{ request('launching_date_from') }}" autocomplete="off">
                        </div>
                        <div class="mb-3 col-md-6 col-xl-2">
                            <input type="text" name="launching_date_to" id="launching_date_to" class="form-control datetimepicker" placeholder="To Date" value="{{ request('launching_date_to') }}" autocomplete="off">
                        </div>
                        <div class="mb-3 col-md-6 col-xl-auto">
                            <div class="w3filter-actions">
                                <button type="submit" name="search" class="btn btn-primary">{{ __('appmanager::appmanager.search') }}</button>
                                <a href="{{ url()->current() }}" class="btn btn-danger">{{ __('appmanager::appmanager.reset') }}</a>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="card w3apps-list-card">
    <div class="card-header">
        <h4 class="card-title">{{ $listTitle }} ({{ $totalCount ?? $w3apps->total() }})</h4>
        <div>
            <a class="btn btn-primary" href="{{ route('admin.appmanager.w3apps.create') }}?step=1"><i class="icon-plus"></i> {{ __('appmanager::appmanager.add_w3app') }}</a>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-responsive-lg mb-0">
                <thead>
                    <tr>
                        <th class="w3c-no">{{ __('appmanager::appmanager.col_sno') }}</th>
                        <th class="w3c-preview">{{ __('appmanager::appmanager.col_preview') }}</th>
                        <th class="w3c-title">{{ __('appmanager::appmanager.field_title') }}</th>
                        <th class="w3c-type">{{ __('appmanager::appmanager.col_type') }}</th>
                        <th class="w3c-author">{{ __('appmanager::appmanager.col_author') }}</th>
                        <th class="w3c-downloads">{{ __('appmanager::appmanager.col_downloads') }}</th>
                        <th class="w3c-status">{{ __('appmanager::appmanager.col_status') }}</th>
                        <th class="w3c-devstatus">{{ __('appmanager::appmanager.col_development_status') }}</th>
                        <th class="w3c-date">{{ __('appmanager::appmanager.col_launching_date') }}</th>
                        <th class="w3c-action">{{ __('appmanager::appmanager.col_action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($w3apps as $w3app)
                        @include('appmanager::admin.w3apps.partials.catalog_row', [
                            'w3app' => $w3app,
                            'sno' => $w3apps->firstItem() + $loop->index,
                            'depth' => 0,
                            'rootId' => $w3app->id,
                        ])
                    @empty
                        <tr>
                            <td colspan="10" class="text-center text-muted py-4">{{ $hasCatalogFilters ? __('appmanager::appmanager.no_w3apps_found') : __('appmanager::appmanager.no_w3apps_yet') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="card-footer d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div class="d-flex align-items-center gap-3">
            <form method="get" action="{{ url()->current() }}" class="d-flex align-items-center gap-2">
                @foreach (request()->except('per_page', 'page') as $key => $value)
                    @if (is_scalar($value))
                        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                    @endif
                @endforeach
                <select class="default-select form-control w3c-pagesize" name="per_page" id="w3appPageSize" aria-label="Page size">
                    @foreach ([10, 25, 50] as $size)
                        <option value="{{ $size }}" @selected($perPage === $size)>{{ $size }}</option>
                    @endforeach
                </select>
            </form>
            <span class="w3c-entries">{{ __('appmanager::appmanager.pagination_summary', [
                'from' => $w3apps->firstItem() ?? 0,
                'to' => $w3apps->lastItem() ?? 0,
                'total' => $w3apps->total(),
            ]) }}</span>
        </div>
        {{ $w3apps->onEachSide(1)->links() }}
    </div>
</div>