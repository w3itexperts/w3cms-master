@extends('appmanager::admin.layout.w3apps')

@section('w3apps_main')


        <div class="container-fluid w3apps-page" data-w3apps-page="assets" data-w3apps-title="{{ $page_title }}">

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
                    <div class="card accordion accordion-rounded-stylish accordion-bordered" id="w3asset-search-outer">
                        <div class="accordion-header card-header justify-content-start rounded-lg" data-bs-toggle="collapse" data-bs-target="#w3asset-search-sec" aria-expanded="true">
                            <span class="accordion-header-icon"></span>
                            <h4 class="accordion-header-text m-0">Search Assets</h4>
                            <span class="accordion-header-indicator"></span>
                        </div>
                        <div class="card-body collapse show accordion__body" id="w3asset-search-sec" data-bs-parent="#w3asset-search-outer">
                            <form action="{{ route('admin.appmanager.assets.index') }}" method="get">
                                <input type="hidden" name="todo" value="Filter">
                                <div class="row align-items-end">
                                    <div class="mb-3 col-12 col-xl-3">
                                        <input type="search" name="q" class="form-control" placeholder="Search assets by name, tag, code…" aria-label="Search assets" value="{{ request('q') }}">
                                    </div>
                                    <div class="mb-3 col-6 col-xl">
                                        <select name="type" class="default-select form-control" aria-label="Asset file type">
                                            <option value="">All File Types</option>
                                            @foreach (($fileTypes ?? config('appmanager.file_types', [])) as $typeKey => $typeLabel)
                                                <option value="{{ $typeKey }}" @selected(request('type') === $typeKey)>{{ $typeLabel }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="mb-3 col-6 col-xl">
                                        <select name="w3app_id" class="default-select form-control" aria-label="Select W3App">
                                            <option value="">Select W3App</option>
                                            @foreach (($w3apps ?? []) as $w3app)
                                                <option value="{{ $w3app->id }}" @selected((string) request('w3app_id') === (string) $w3app->id)>{{ $w3app->title }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="mb-3 col-6 col-xl">
                                        <input type="text" name="from" class="form-control datetimepicker" placeholder="From Date" aria-label="From Date" value="{{ request('from') }}" autocomplete="off">
                                    </div>
                                    <div class="mb-3 col-6 col-xl">
                                        <input type="text" name="to" class="form-control datetimepicker" placeholder="To Date" aria-label="To Date" value="{{ request('to') }}" autocomplete="off">
                                    </div>
                                    <div class="mb-3 col-12 col-xl-auto">
                                        <div class="w3filter-actions">
                                            <input type="submit" name="search" value="Search" class="btn btn-primary">
                                            <a href="{{ route('admin.appmanager.assets.index') }}" class="btn btn-danger">Reset</a>
                                            <button type="button" class="btn btn-primary" data-bs-toggle="offcanvas" data-bs-target="#w3appsAssetDrawer" aria-controls="w3appsAssetDrawer"><i class="icon-plus"></i> Upload Asset</button>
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
                    <div class="card">
                        <div class="card-header">
                            <h4 class="card-title">{{ __('appmanager::appmanager.breadcrumb_assets') }} ({{ $assets->total() }})</h4>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-responsive-lg mb-0">
                                    <thead>
                                        <tr>
                                            <th><strong>S.No.</strong></th>
                                            <th><strong>Preview</strong></th>
                                            <th><strong>Title</strong></th>
                                            <th><strong>Asset Type</strong></th>
                                            <th><strong>W3App</strong></th>
                                            <th><strong>Version</strong></th>
                                            <th><strong>File Size</strong></th>
                                            <th><strong>Created At</strong></th>
                                            <th class="text-center"><strong>Actions</strong></th>
                                        </tr>
                                    </thead>
                                    <tbody>
@include('appmanager::admin.assets.partials.table_rows')
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="card-footer w3dl-table-footer py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <span class="small text-muted">{{ __('appmanager::appmanager.pagination_summary', ['from' => $assets->firstItem() ?? 0, 'to' => $assets->lastItem() ?? 0, 'total' => $assets->total()]) }}</span>
                            {{ $assets->onEachSide(1)->links() }}
                        </div>
                    </div>
                </div>
            </div>

    <div class="offcanvas offcanvas-end w3apps-offcanvas w3asset-upload-drawer" tabindex="-1" id="w3appsAssetDrawer" aria-labelledby="w3appsAssetDrawerLabel">
        <div class="offcanvas-body">
            <div class="w3asset-drawer-top">
                <div class="w3asset-drawer-hero">
                    <span class="w3asset-drawer-hero-ico" aria-hidden="true"><i class="fa-solid fa-cube"></i></span>
                    <div>
                        <h5 class="w3asset-drawer-title" id="w3appsAssetDrawerLabel">Upload Asset</h5>
                        <p class="w3asset-drawer-sub mb-0">Add a new supporting file for a W3App. You can associate it with a specific version (optional).</p>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
            </div>
            <form class="w3asset-drawer-form" id="w3assetDrawerForm" method="post" action="{{ route('admin.appmanager.assets.store') }}" enctype="multipart/form-data" data-store-action="{{ route('admin.appmanager.assets.store') }}" data-update-action="{{ route('admin.appmanager.assets.update', ['id' => '__ID__']) }}">
                @csrf
                <div class="row g-3 mb-3 align-items-end w3asset-drawer-w3app-row">
                    <div class="col-7">
                        <label class="form-label">W3App <span class="text-danger">*</span></label>
                        <select class="default-select form-control custom-image-select image-select w3asset-w3app-select w3asset-drawer-select" name="w3app_id" title="W3App" required>
                            <option value="">Select W3App</option>
                            @foreach ($w3apps as $w3app)
                                <option value="{{ $w3app->id }}">{{ $w3app->title }} ({{ $w3app->code }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-5">
                        <label class="form-label">Version</label>
                        <select class="default-select form-control w3asset-drawer-select" name="w3app_version_id" title="Version">
                            <option value="">— None —</option>
                        </select>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Title <span class="text-danger">*</span></label>
                    <input class="form-control" type="text" name="title" value="{{ old('title') }}" required>
                </div>
                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center gap-2">
                        <label class="form-label mb-0">Description / Details</label>
                        <span class="w3asset-char-count text-muted">51 / 1000</span>
                    </div>
                    <textarea class="form-control" name="detail" rows="4">{{ old('detail') }}</textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label">File Type <span class="text-danger">*</span></label>
                    <select class="default-select form-control w3asset-type-select w3asset-drawer-select" id="w3assetTypeSelect" name="type" title="File type">
                        @foreach (($fileTypes ?? config('appmanager.file_types', [])) as $typeKey => $typeLabel)
                            <option value="{{ $typeKey }}" @selected($typeKey === 'other')>{{ $typeLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3 w3asset-upload-info">
                    <div class="w3asset-upload-info-hd"><i class="fa-solid fa-circle-info" aria-hidden="true"></i> Upload guidelines</div>
                    <p class="mb-2"><strong>Maximum file size:</strong> 500 MB</p>
                    <p class="mb-0 small text-muted">Allowed: PDF, DOC, DOCX, XLS, XLSX, PPT, PPTX, PNG, JPG, GIF, WEBP, MP4, ZIP</p>
                </div>
                <div class="mb-3">
                    <div class="w3asset-upload-drop dropzone" id="w3assetAssetDrop">
                        <div class="dz-message needsclick">
                            <i class="fa-solid fa-cloud-arrow-up w3asset-upload-drop-ic" aria-hidden="true"></i>
                            <span class="w3asset-upload-drop-t">Drag &amp; drop file here</span>
                            <span class="w3asset-upload-drop-s">or <span class="text-primary">click to browse</span></span>
                        </div>
                    </div>
                </div>
                <input type="file" name="asset_file" id="w3assetFileInput" class="visually-hidden" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.png,.jpg,.jpeg,.gif,.webp,.mp4,.zip" tabindex="-1">
                <div class="w3drawer-foot w3asset-drawer-foot">
                    <button type="button" class="btn btn-outline-primary" data-bs-dismiss="offcanvas">Cancel</button>
                    <button type="submit" class="btn btn-primary">Upload Asset</button>
                </div>
            </form>
        </div>
    </div>
        </div>
    
@endsection

