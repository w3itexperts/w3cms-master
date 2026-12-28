@extends('appmanager::admin.layout.w3apps')

@section('w3apps_main')

@php
    $sort = request('sort', 'latest');
    $typeFilter = request()->has('type') ? request('type') : 'T';
    $hasThemesFilters = collect([
        'title', 'author_id', 'type', 'status', 'is_featured',
        'launching_date_from', 'launching_date_to', 'keywords', 'sort',
    ])->contains(fn ($key) => filled(request($key)));
@endphp

<div class="container-fluid w3apps-page w3themes-page" data-w3apps-page="themes-list" data-w3apps-title="{{ $breadcrumb_active ?? $page_title }}">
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
                <li class="breadcrumb-item active"><a href="javascript:void(0)">{{ $page_title }}</a></li>
            </ol>
        </div>
    </div>

    <div class="row">
        <div class="col-xl-12">
            <div class="card accordion accordion-rounded-stylish accordion-bordered" id="search-sec-outer-themes">
                <div class="accordion-header card-header justify-content-start rounded-lg{{ $hasThemesFilters ? '' : ' collapsed' }}" data-bs-toggle="collapse" data-bs-target="#rounded-search-sec-themes">
                    <span class="accordion-header-icon"></span>
                    <h4 class="accordion-header-text m-0">{{ __('appmanager::appmanager.search_website_themes') }}</h4>
                    <span class="accordion-header-indicator"></span>
                </div>
                <div class="card-body collapse accordion__body{{ $hasThemesFilters ? ' show' : '' }}" id="rounded-search-sec-themes" data-bs-parent="#search-sec-outer-themes">
                    <form method="get" action="{{ route('admin.appmanager.themes.index') }}" id="w3appSearchForm">
                        <input type="hidden" name="per_page" value="{{ $perPage }}">
                        @if (filled($sort) && $sort !== 'latest')
                            <input type="hidden" name="sort" value="{{ $sort }}">
                        @endif
                        <div class="row align-items-end">
                            <div class="mb-3 col-md-6 col-xl-3">
                                <input type="search" name="title" class="form-control" placeholder="{{ __('appmanager::appmanager.field_title') }}" value="{{ request('title') }}">
                            </div>
                            <div class="mb-3 col-md-6 col-xl-3">
                                <select name="author_id" class="default-select form-control" aria-label="{{ __('appmanager::appmanager.select_author') }}">
                                    <option value="">{{ __('appmanager::appmanager.select_author') }}</option>
                                    @foreach ($authors as $author)
                                        <option value="{{ $author->id }}" @selected((string) request('author_id') === (string) $author->id)>{{ $author->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="mb-3 col-md-6 col-xl-3">
                                <select name="type" class="default-select form-control" aria-label="{{ __('appmanager::appmanager.select_type') }}">
                                    <option value="">{{ __('appmanager::appmanager.all_types') }}</option>
                                    <option value="T" @selected($typeFilter === 'T')>{{ config('appmanager.w3app_types.T', 'Theme') }}</option>
                                    <option value="A" @selected($typeFilter === 'A')>{{ config('appmanager.w3app_types.A', 'Admin Theme') }}</option>
                                </select>
                            </div>
                            <div class="mb-3 col-md-6 col-xl-3">
                                <select name="status" class="default-select form-control" aria-label="{{ __('appmanager::appmanager.select_status') }}">
                                    <option value="">{{ __('appmanager::appmanager.select_status') }}</option>
                                    @foreach (config('appmanager.w3app_status', []) as $code => $label)
                                        <option value="{{ $code }}" @selected(request('status') === $code)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="mb-3 col-md-6 col-xl-2">
                                <select name="is_featured" class="default-select form-control" aria-label="{{ __('appmanager::appmanager.featured_any') }}">
                                    <option value="">{{ __('appmanager::appmanager.featured_any') }}</option>
                                    <option value="1" @selected(request('is_featured') === '1')>{{ __('appmanager::appmanager.featured') }}</option>
                                    <option value="0" @selected(request('is_featured') === '0')>{{ __('appmanager::appmanager.not_featured') }}</option>
                                </select>
                            </div>
                            <div class="mb-3 col-md-6 col-xl-2">
                                <input type="text" name="launching_date_from" class="form-control datetimepicker" placeholder="From Date" value="{{ request('launching_date_from') }}" autocomplete="off">
                            </div>
                            <div class="mb-3 col-md-6 col-xl-2">
                                <input type="text" name="launching_date_to" class="form-control datetimepicker" placeholder="To Date" value="{{ request('launching_date_to') }}" autocomplete="off">
                            </div>
                            <div class="mb-3 col-md-6 col-xl-2">
                                <input type="search" name="keywords" class="form-control" placeholder="{{ __('appmanager::appmanager.field_keywords') }}" value="{{ request('keywords') }}">
                            </div>
                            <div class="mb-3 col-md-12 col-xl-4">
                                <div class="w3filter-actions">
                                    <button type="submit" name="search" class="btn btn-primary">{{ __('appmanager::appmanager.search') }}</button>
                                    <a href="{{ route('admin.appmanager.themes.index') }}" class="btn btn-danger">{{ __('appmanager::appmanager.reset') }}</a>
                                    <button type="button" class="btn btn-primary" disabled title="{{ __('appmanager::appmanager.export_coming_soon') }}"><i class="icon-download"></i> {{ __('appmanager::appmanager.export') }}</button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="w3t-toolbar d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <h5 class="mb-0 w3t-count">{{ $listTitle }} ({{ $w3apps->total() }})</h5>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <a class="btn btn-primary btn-sm" href="{{ route('admin.appmanager.w3apps.create') }}?type=T"><i class="icon-plus"></i> {{ __('appmanager::appmanager.add_theme') }}</a>
            <select class="default-select form-control w3t-sort" id="w3tSort" aria-label="{{ __('appmanager::appmanager.sort_by') }}">
                <option value="latest" @selected($sort === 'latest')>{{ __('appmanager::appmanager.sort_latest') }}</option>
                <option value="oldest" @selected($sort === 'oldest')>{{ __('appmanager::appmanager.sort_oldest') }}</option>
                <option value="downloads" @selected($sort === 'downloads')>{{ __('appmanager::appmanager.sort_most_downloaded') }}</option>
                <option value="rating" @selected($sort === 'rating')>{{ __('appmanager::appmanager.sort_top_rated') }}</option>
            </select>
        </div>
    </div>

    <div class="w3t-grid mb-0" id="w3tGrid">
        @forelse ($w3apps as $w3app)
            @php
                $cardClass = $loop->iteration === 2 ? 'w3t-card w3t-card--bar' : 'w3t-card w3t-card--baked';
                $cover = $w3app->coverUrl() ?: $w3app->fileUrl($w3app->icon) ?: asset('modules/appmanager/images/w3apps/themes/indiro.png');
                $version = $w3app->latestVersion?->version;
                $verLabel = $version ? 'v'.$version : 'v—';
                $plainDesc = trim(preg_replace('/\s+/', ' ', strip_tags($w3app->excerpt ?: $w3app->description ?: '')));
                $primaryCategory = $w3app->categories->firstWhere('pivot.is_primary', true) ?? $w3app->categories->first();
                $ratingAvg = $w3app->user_reviews_avg_rating ? round((float) $w3app->user_reviews_avg_rating, 1) : 0;
                $ratingCount = (int) ($w3app->user_reviews_count ?? 0);
                $statusBadgeClass = $w3app->status === 'L' ? 'badge w3t-live' : 'badge '.$w3app->statusBadgeClass();
            @endphp
            <article class="{{ $cardClass }}" tabindex="0">
                <img class="w3t-img" src="{{ $cover }}" alt="{{ $w3app->title }}">
                <div class="w3t-bar">
                    <h6 class="w3t-name">{{ $w3app->title }}</h6>
                    <span class="w3t-ver">{{ $verLabel }}</span>
                </div>
                <div class="w3t-ov">
                    <div class="w3t-ov-head">
                        <div class="w3t-ov-titles">
                            <h5 class="w3t-ov-title">{{ $w3app->title }}</h5>
                            <span class="w3t-ver">{{ $verLabel }}</span>
                        </div>
                        <span class="{{ $statusBadgeClass }}">{{ $w3app->statusLabel() }}</span>
                    </div>
                    <div class="w3t-by">
                        <i class="fa-regular fa-user"></i>
                        @if ($w3app->author)
                            {{ __('appmanager::appmanager.by_author', ['name' => $w3app->author->name]) }}
                        @else
                            —
                        @endif
                    </div>
                    @if ($plainDesc !== '')
                        <p class="w3t-desc">{{ $plainDesc }}</p>
                    @endif
                    <div class="w3t-tags">
                        @if ($primaryCategory)
                            <span>{{ $primaryCategory->title }}</span>
                        @endif
                    </div>
                    <div class="w3t-meta">
                        <span class="w3t-rate">
                            <i class="fa-solid fa-star"></i>
                            @if ($ratingCount > 0)
                                {{ number_format($ratingAvg, 1) }} ({{ number_format($ratingCount) }})
                            @else
                                —
                            @endif
                        </span>
                        <span class="w3t-dl">
                            <i class="fa-solid fa-download"></i> {{ number_format($w3app->downloads_count) }}
                        </span>
                    </div>
                    <div class="w3t-acts">
                        <a class="btn w3t-btn w3t-btn-edit" href="{{ route('admin.appmanager.w3apps.edit', $w3app->id) }}"><i class="icon-pencil"></i> {{ __('appmanager::appmanager.edit') }}</a>
                        <a href="{{ route('admin.appmanager.w3apps.destroy', $w3app->id) }}" class="btn w3t-btn w3t-btn-del deleteRecord" data-alert_text="{{ __('appmanager::appmanager.confirm_delete_theme') }}"><i class="icon-trash"></i> {{ __('appmanager::appmanager.delete') }}</a>
                        <a class="btn w3t-btn w3t-btn-view" href="{{ route('admin.appmanager.w3apps.view', $w3app->id) }}"><i class="icon-eye"></i> {{ __('appmanager::appmanager.view') }}</a>
                    </div>
                </div>
            </article>
        @empty
            <p class="text-muted mb-0">{{ $hasThemesFilters ? __('appmanager::appmanager.no_w3apps_found') : __('appmanager::appmanager.no_themes_yet') }}</p>
        @endforelse
    </div>

    <div class="w3t-footer">
        <span class="w3t-entries">{{ __('appmanager::appmanager.pagination_summary', [
            'from' => $w3apps->firstItem() ?? 0,
            'to' => $w3apps->lastItem() ?? 0,
            'total' => $w3apps->total(),
        ]) }}</span>
        @if ($w3apps->hasPages())
            <nav aria-label="{{ __('appmanager::appmanager.title_website_themes') }} pagination">
                {!! str_replace('class="pagination"', 'class="pagination pagination-sm mb-0 w3c-pager"', $w3apps->onEachSide(1)->withQueryString()->links()->toHtml()) !!}
            </nav>
        @endif
    </div>
</div>

@endsection