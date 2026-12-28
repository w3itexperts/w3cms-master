@extends('appmanager::admin.layout.w3apps')

@section('w3apps_main')

        <div class="container-fluid w3apps-page" data-w3apps-page="categories" data-w3apps-title="{{ $page_title }}">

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

            <div class="row">
                <div class="col-xl-12">
                    <div class="card accordion accordion-rounded-stylish accordion-bordered" id="w3cat-search-outer">
                        <div class="accordion-header card-header justify-content-start rounded-lg" data-bs-toggle="collapse" data-bs-target="#w3cat-search-sec" aria-expanded="true">
                            <span class="accordion-header-icon"></span>
                            <h4 class="accordion-header-text m-0">Search Categories</h4>
                            <span class="accordion-header-indicator"></span>
                        </div>
                        <div class="card-body collapse show accordion__body" id="w3cat-search-sec" data-bs-parent="#w3cat-search-outer">
                            <form id="w3catFilterForm" action="{{ route('admin.appmanager.categories.index') }}" method="get">
                                <div class="row align-items-center">
                                    <div class="mb-3 col-xl-4">
                                        <input type="search" name="q" id="w3catSearch" class="form-control" placeholder="Search category by title, code or slug…" aria-label="Search categories" value="{{ request('q') }}">
                                    </div>
                                    <div class="mb-3 col-xl-2">
                                        <select name="status" class="default-select form-control" aria-label="All Status">
                                            <option value="">All Status</option>
                                            <option value="active" @selected(request('status') === 'active')>Active</option>
                                            <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
                                        </select>
                                    </div>
                                    <div class="mb-3 col-xl-2">
                                        <select name="scope" class="default-select form-control" aria-label="All Category Scope">
                                            <option value="">All Category Scope</option>
                                            <option value="ALL" @selected(request('scope') === 'ALL')>All W3App types</option>
                                            <option value="A" @selected(request('scope') === 'A')>Admin Theme</option>
                                            <option value="T" @selected(request('scope') === 'T')>Theme</option>
                                            <option value="M" @selected(request('scope') === 'M')>Module</option>
                                            <option value="S" @selected(request('scope') === 'S')>Solution</option>
                                        </select>
                                    </div>
                                    <div class="mb-3 col-xl-4">
                                        <div class="w3filter-actions">
                                            <button type="button" class="btn btn-danger" id="w3catReset">Reset</button>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-xl-12" id="w3catListing">
                    @include('appmanager::admin.categories.partials.listing')
                </div>
            </div>

    <div class="offcanvas offcanvas-end w3apps-offcanvas w3cat-category-drawer" tabindex="-1" id="w3appsCategoryDrawer" aria-labelledby="w3appsCategoryDrawerLabel">
        <div class="offcanvas-body">
            <div class="w3cat-drawer-top">
                <div class="w3cat-drawer-hero">
                    <span class="w3cat-drawer-hero-ico" aria-hidden="true"><i class="fa-regular fa-folder-open"></i></span>
                    <div>
                        <h5 class="w3cat-drawer-title" id="w3appsCategoryDrawerLabel"><span id="w3appsCategoryDrawerTitleText">Add Category</span></h5>
                        <p class="w3cat-drawer-sub mb-0" id="w3appsCategoryDrawerSubText">Create a new category for organizing W3Apps in the marketplace.</p>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
            </div>
            <form class="w3cat-drawer-form" id="w3catDrawerForm" method="post" action="{{ route('admin.appmanager.categories.store') }}" enctype="multipart/form-data" data-store-action="{{ route('admin.appmanager.categories.store') }}" data-update-action="{{ route('admin.appmanager.categories.update', ['id' => '__ID__']) }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label" for="w3catParentId">Parent Category</label>
                    <select class="default-select form-control w3cat-drawer-select" id="w3catParentId" name="parent_id" title="Parent Category">
                        @include('appmanager::admin.categories.partials.parent_options')
                    </select>
                    <div class="invalid-feedback d-block w3cat-field-error" data-field="parent_id"></div>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-md-6 d-none" id="w3catCodeWrap">
                        <label class="form-label" for="w3catCode">Category Code</label>
                        <input class="form-control" type="text" id="w3catCode" value="" readonly tabindex="-1">
                    </div>
                    <div class="col-md-12" id="w3catSortWrap">
                        <label class="form-label" for="w3catSortOrder">Sort Order</label>
                        <input class="form-control" type="number" id="w3catSortOrder" name="sort_order" min="0" value="{{ old('sort_order', 0) }}">
                        <div class="invalid-feedback d-block w3cat-field-error" data-field="sort_order"></div>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="w3catTitle">Title <span class="text-danger">*</span></label>
                    <input class="form-control" type="text" id="w3catTitle" name="title" placeholder="Enter category title" value="{{ old('title') }}">
                    <div class="invalid-feedback d-block w3cat-field-error" data-field="title"></div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="w3catSlug">Slug <span class="text-danger">*</span></label>
                    <div class="input-group w3cat-slug-group">
                        <span class="input-group-text" aria-hidden="true"><i class="fa-solid fa-link text-primary"></i></span>
                        <input class="form-control" type="text" id="w3catSlug" name="slug" placeholder="e.g. project-management" value="{{ old('slug') }}">
                    </div>
                    <div class="form-text">Use lowercase letters, numbers and hyphens only.</div>
                    <div class="invalid-feedback d-block w3cat-field-error" data-field="slug"></div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="w3catScope">Category Scope <span class="text-danger">*</span></label>
                    <select class="default-select form-control w3cat-drawer-select" id="w3catScope" name="category_scope" title="Category Scope">
                        <option value="ALL" @selected(old('category_scope', 'ALL') === 'ALL')>All W3App types</option>
                        <option value="A" @selected(old('category_scope') === 'A')>Admin Theme</option>
                        <option value="T" @selected(old('category_scope') === 'T')>Theme</option>
                        <option value="M" @selected(old('category_scope') === 'M')>Module</option>
                        <option value="S" @selected(old('category_scope') === 'S')>Solution</option>
                    </select>
                    <div class="invalid-feedback d-block w3cat-field-error" data-field="category_scope"></div>
                </div>
                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center gap-2">
                        <label class="form-label mb-0" for="w3catDescription">Description</label>
                        <span class="w3cat-char-count text-muted" id="w3catDescCount">0 / 500</span>
                    </div>
                    <textarea class="form-control" id="w3catDescription" name="description" rows="4" maxlength="500" placeholder="Enter category description (optional)">{{ old('description') }}</textarea>
                    <div class="invalid-feedback d-block w3cat-field-error" data-field="description"></div>
                </div>
                <div class="row g-3 mb-3 align-items-start">
                    <div class="col-7">
                        <label class="form-label d-block">Icon (Optional)</label>
                        <div class="w3cat-icon-pick">
                            <span class="w3cat-icon-preview" aria-hidden="true"><i class="fa-regular fa-folder-open text-primary"></i></span>
                            <div class="w3cat-icon-pick-body">
                                <input type="file" id="w3catIconFile" name="icon_file" class="visually-hidden" accept=".png,.svg,image/png,image/svg+xml" tabindex="-1">
                                <button type="button" class="btn btn-outline-primary w3cat-icon-choose-btn" id="w3catIconChooseBtn"><i class="fa-solid fa-upload me-1"></i> Choose Icon</button>
                                <p class="w3cat-icon-hint mb-0">Recommended size: 64 × 64 px (PNG, SVG)</p>
                                <div class="invalid-feedback d-block w3cat-field-error" data-field="icon_file"></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-5">
                        <label class="form-label" for="w3catStatus">Status <span class="text-danger">*</span></label>
                        <select class="default-select form-control w3cat-drawer-select w3cat-status-select" id="w3catStatus" name="status" title="Status">
                            <option value="active" @selected(old('status', 'active') === 'active') data-content="&lt;span class='badge bg-success-subtle text-success'&gt;Active&lt;/span&gt;">Active</option>
                            <option value="inactive" @selected(old('status') === 'inactive') data-content="&lt;span class='badge bg-danger-subtle text-danger'&gt;Inactive&lt;/span&gt;">Inactive</option>
                        </select>
                        <div class="invalid-feedback d-block w3cat-field-error" data-field="status"></div>
                    </div>
                </div>
                <div class="w3drawer-foot w3cat-drawer-foot">
                    <button type="button" class="btn btn-outline-primary" data-bs-dismiss="offcanvas">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="w3catSaveBtn">Save Category</button>
                </div>
            </form>
        </div>
    </div>
        </div>

@endsection