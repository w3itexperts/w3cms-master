@extends('appmanager::admin.layout.w3apps')

@section('w3apps_main')

        <div class="container-fluid w3apps-page w3tp-page" data-w3apps-page="theme-presets" data-w3apps-title="{{ $page_title }}">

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


            <div class="row">
                <div class="col-xl-12">
                    <div class="card accordion accordion-rounded-stylish accordion-bordered" id="w3tp-search-outer">
                        <div class="accordion-header card-header justify-content-start rounded-lg" data-bs-toggle="collapse" data-bs-target="#w3tp-search-sec" aria-expanded="true">
                            <span class="accordion-header-icon"></span>
                            <h4 class="accordion-header-text m-0">Search Theme Presets</h4>
                            <span class="accordion-header-indicator"></span>
                        </div>
                        <div class="card-body collapse show accordion__body" id="w3tp-search-sec" data-bs-parent="#w3tp-search-outer">
                            <form action="{{ route('admin.appmanager.theme_presets.index') }}" method="get">
                                <input type="hidden" name="todo" value="Filter">
                                <div class="row align-items-end">
                                    <div class="mb-3 col-md-6 col-xl-3">
                                        <input type="search" name="q" class="form-control" placeholder="Preset Title" aria-label="Preset Title" value="{{ request('q') }}">
                                    </div>
                                    <div class="mb-3 col-md-6 col-xl-3">
                                        <select name="w3app_id" class="default-select form-control" aria-label="Select Theme">
                                            <option value="">Select Theme</option>
                                            @foreach ($themeW3apps as $w3app)
                                                <option value="{{ $w3app->id }}" @selected((string) request('w3app_id') === (string) $w3app->id)>{{ $w3app->title }} ({{ $w3app->slug }})</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="mb-3 col-md-6 col-xl-3">
                                        <select name="w3app_type" class="default-select form-control" aria-label="Select Type">
                                            <option value="">Select Type</option>
                                            <option value="T" @selected(request('w3app_type') === 'T')>Theme</option>
                                            <option value="A" @selected(request('w3app_type') === 'A')>Admin Theme</option>
                                        </select>
                                    </div>
                                    <div class="mb-3 col-md-6 col-xl-3">
                                        <select name="status" class="default-select form-control" aria-label="Select Status">
                                            <option value="">Select Status</option>
                                            <option value="active" @selected(request('status') === 'active')>Active</option>
                                            <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
                                        </select>
                                    </div>
                                    <div class="mb-3 col-md-6 col-xl-3">
                                        <select name="author_id" class="default-select form-control" aria-label="Select Author">
                                            <option value="">Select Author</option>
                                            @foreach ($authors as $author)
                                                <option value="{{ $author->id }}" @selected((string) request('author_id') === (string) $author->id)>{{ $author->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="mb-3 col-md-6 col-xl-3">
                                        <div class="w3filter-actions">
                                            <input type="submit" name="search" value="Search" class="btn btn-primary">
                                            <a href="{{ route('admin.appmanager.theme_presets.index') }}" class="btn btn-danger">Reset</a>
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
                            <h4 class="card-title">{{ __('appmanager::appmanager.title_theme_presets') }} ({{ $presets->total() }})</h4>
                            <button type="button" class="btn btn-primary" id="w3tpAdd" data-bs-toggle="offcanvas" data-bs-target="#w3tpDrawer" aria-controls="w3tpDrawer"><i class="fa-solid fa-plus"></i> Add Preset</button>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-responsive-lg mb-0 align-middle w3apps-table">
                                    <thead>
                                        <tr>
                                            <th><strong>S.No.</strong></th>
                                            <th><strong>Preview</strong></th>
                                            <th><strong>Preset Title</strong></th>
                                            <th><strong>Theme (W3App)</strong></th>
                                            <th><strong>Type</strong></th>
                                            <th><strong>Author</strong></th>
                                            <th><strong>Demo Link</strong></th>
                                            <th><strong>Status</strong></th>
                                            <th class="text-center"><strong>Action</strong></th>
                                        </tr>
                                    </thead>
                                    <tbody>
@include('appmanager::admin.theme_presets.partials.table_rows')
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="card-footer w3dl-table-footer py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <span class="small text-muted">{{ __('appmanager::appmanager.pagination_summary', ['from' => $presets->firstItem() ?? 0, 'to' => $presets->lastItem() ?? 0, 'total' => $presets->total()]) }}</span>
                            {{ $presets->onEachSide(1)->links() }}
                        </div>
                    </div>
                </div>
            </div>

    <div class="offcanvas offcanvas-end w3apps-offcanvas w3tp-drawer" tabindex="-1" id="w3tpDrawer" aria-labelledby="w3tpDrawerTitle">
        <div class="offcanvas-body">
            <div class="w3tp-drawer-top">
                <div class="w3tp-drawer-hero">
                    <span class="w3tp-drawer-hero-ico" aria-hidden="true"><i class="fa-solid fa-plus"></i></span>
                    <div>
                        <h5 class="w3tp-drawer-title" id="w3tpDrawerTitle"><span id="w3tpDrawerTitleText">Add Theme Preset</span></h5>
                        <p class="w3tp-drawer-sub mb-0" id="w3tpDrawerSubText">Create a new design preset for an existing Theme.</p>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
            </div>
            <form class="w3tp-drawer-form" id="w3tpDrawerForm" method="post" action="{{ route('admin.appmanager.theme_presets.store') }}" enctype="multipart/form-data" data-store-action="{{ route('admin.appmanager.theme_presets.store') }}" data-update-action="{{ route('admin.appmanager.theme_presets.update', ['id' => '__ID__']) }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label" for="w3tpW3app">Parent Theme (W3App) <span class="text-danger">*</span></label>
                    <select class="default-select form-control w3tp-drawer-select" id="w3tpW3app" name="w3app_id" title="Parent Theme" required>
                        <option value="">Select Theme</option>
                        @foreach ($themeW3apps as $w3app)
                            <option value="{{ $w3app->id }}">{{ $w3app->title }} ({{ $w3app->slug }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="w3tpTitle">Preset Title <span class="text-danger">*</span></label>
                    <input class="form-control" type="text" id="w3tpTitle" name="title" placeholder="Enter preset title" value="{{ old('title') }}" required>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <label class="form-label" for="w3tpSortOrder">Display Order</label>
                        <input class="form-control" type="number" id="w3tpSortOrder" name="sort_order" min="0" value="{{ old('sort_order', 0) }}">
                    </div>
                    <div class="col-6">
                        <label class="form-label" for="w3tpStatus">Status <span class="text-danger">*</span></label>
                        <select class="default-select form-control w3tp-drawer-select w3tp-status-select" id="w3tpStatus" name="status" title="Status">
                            <option value="active" @selected(old('status', 'active') === 'active')>Active</option>
                            <option value="inactive" @selected(old('status') === 'inactive')>Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="w3tpDemo">Demo Link</label>
                    <div class="input-group w3tp-demo-group">
                        <span class="input-group-text" aria-hidden="true"><i class="fa-solid fa-link text-primary"></i></span>
                        <input class="form-control" type="url" id="w3tpDemo" name="demo_link" placeholder="https://www.example.com/demo" value="{{ old('demo_link') }}">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label d-block">Preset Preview Image</label>
                    <div class="w3tp-drop w3tp-drop--image" id="w3tpPreviewDrop" role="button" tabindex="0" aria-label="Upload preset preview image">
                        <input type="file" id="w3tpPreviewFile" name="preview_file" class="visually-hidden" accept=".jpg,.jpeg,.png,image/jpeg,image/png" tabindex="-1">
                        <i class="fa-solid fa-cloud-arrow-up w3tp-drop-ic" aria-hidden="true"></i>
                        <span class="w3tp-drop-t">Drag &amp; drop preview image here or click to browse</span>
                        <span class="w3tp-drop-s">Recommended: 1920 × 1080 px, JPG or PNG (Max 2 MB)</span>
                        <span class="w3tp-drop-file text-primary d-none" id="w3tpPreviewName"></span>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label d-block">Preset Configuration (XML)</label>
                    <div class="w3tp-drop w3tp-drop--xml" id="w3tpXmlDrop" role="button" tabindex="0" aria-label="Upload preset configuration XML">
                        <input type="file" id="w3tpXmlFile" name="preset_xml_file" class="visually-hidden" accept=".xml,text/xml,application/xml" tabindex="-1">
                        <i class="fa-solid fa-file-code w3tp-drop-ic w3tp-drop-ic--xml" aria-hidden="true"></i>
                        <span class="w3tp-drop-t">Drag &amp; drop XML file here or click to browse</span>
                        <span class="w3tp-drop-s">Allowed file type: .xml (Max 5 MB)</span>
                        <span class="w3tp-drop-file text-primary d-none" id="w3tpXmlName"></span>
                    </div>
                </div>
                <div class="w3drawer-foot w3tp-drawer-foot">
                    <button type="button" class="btn btn-outline-primary" data-bs-dismiss="offcanvas">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="w3tpSave"><i class="icon-check"></i> Save Preset</button>
                </div>
            </form>
        </div>
    </div>
        </div>

@endsection
