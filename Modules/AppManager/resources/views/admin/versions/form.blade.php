@extends('appmanager::admin.layout.w3apps')

@section('w3apps_main')

@php
    $isVersionEdit = isset($version) && $version;
@endphp

        <div class="container-fluid w3apps-page w3app-form-page w3ver-form-page" data-w3apps-page="{{ $isVersionEdit ? 'version-edit' : 'version-add' }}" data-w3apps-title="{{ $page_title }}">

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
                        <li class="breadcrumb-item"><a href="{{ route('admin.appmanager.versions.index') }}">{{ __('appmanager::appmanager.breadcrumb_versions') }}</a></li>
                        <li class="breadcrumb-item active"><a href="javascript:void(0)">{{ $breadcrumb_active ?? $page_title }}</a></li>
                    </ol>
                </div>
            </div>


            <form id="w3verForm" action="{{ $isVersionEdit ? route('admin.appmanager.versions.update', $version->id) : route('admin.appmanager.versions.store') }}" method="post" enctype="multipart/form-data" novalidate>
            @csrf
            <input type="hidden" name="save_action" id="vfSaveAction" value="save">
            <div class="row g-3 w3ver-form-top align-items-stretch">
                <div class="col-xl-8 d-flex">
                    <div class="card w3ver-form-card mb-0 flex-grow-1">
                        <div class="card-body">
                            <div class="w3a-sec-head mb-4">
                                <span class="w3a-sec-icon"><i class="icon-info"></i></span>
                                <div>
                                    <h5>Version Information</h5>
                                    <p>Enter core release details and compatibility requirements for this version.</p>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="vfW3app">W3App <span class="w3a-req">*</span></label>
                                <select class="default-select form-control" id="vfW3app" name="w3app_id" title="W3App">
                                    <option value="">Select W3App</option>
                                    @foreach ($w3apps as $w3app)
                                        <option value="{{ $w3app->id }}" @selected((string) old('w3app_id', $version->w3app_id ?? '') === (string) $w3app->id)>{{ $w3app->title }} ({{ $w3app->code }})</option>
                                    @endforeach
                                </select>
                                @include('appmanager::admin.partials.w3a_field_error', ['field' => 'w3app_id'])
                                @include('appmanager::admin.partials.validation_error', ['field' => 'w3app_id'])
                            </div>
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label" for="vfVersion">Version <span class="w3a-req">*</span></label>
                                    <input type="text" class="form-control" id="vfVersion" name="version" value="{{ old('version', $version->version ?? '') }}" placeholder="e.g. 2.1.0" autocomplete="off">
                                    @include('appmanager::admin.partials.w3a_field_error', ['field' => 'version'])
                                    @include('appmanager::admin.partials.validation_error', ['field' => 'version'])
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="vfReleaseType">Release Type <span class="w3a-req">*</span></label>
                                    <select class="default-select form-control" id="vfReleaseType" name="release_type" title="Release Type">
                                        <option value="">Select Release Type</option>
                                        <option value="major" @selected(old('release_type', $version->release_type ?? 'major') === 'major')>Major</option>
                                        <option value="minor" @selected(old('release_type', $version->release_type ?? '') === 'minor')>Minor</option>
                                        <option value="patch" @selected(old('release_type', $version->release_type ?? '') === 'patch')>Patch</option>
                                    </select>
                                    @include('appmanager::admin.partials.w3a_field_error', ['field' => 'release_type'])
                                    @include('appmanager::admin.partials.validation_error', ['field' => 'release_type'])
                                </div>
                            </div>
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label" for="vfDevStatus">Development Status <span class="w3a-req">*</span></label>
                                    <select class="default-select form-control" id="vfDevStatus" name="development_status" title="Development Status">
                                        <option value="">Select Development Status</option>
                                        <option value="P" @selected(old('development_status', $version->development_status ?? 'P') === 'P')>Planning Mode</option>
                                        <option value="D" @selected(old('development_status', $version->development_status ?? '') === 'D')>Development Mode</option>
                                        <option value="TM" @selected(old('development_status', $version->development_status ?? '') === 'TM')>Testing Mode</option>
                                        <option value="L" @selected(old('development_status', $version->development_status ?? '') === 'L')>Live</option>
                                    </select>
                                    @include('appmanager::admin.partials.w3a_field_error', ['field' => 'development_status'])
                                    @include('appmanager::admin.partials.validation_error', ['field' => 'development_status'])
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="vfRelStatus">Release Status <span class="w3a-req">*</span></label>
                                    <select class="default-select form-control" id="vfRelStatus" name="release_status" title="Release Status">
                                        <option value="">Select Release Status</option>
                                        <option value="1" @selected((string) old('release_status', $version->release_status ?? '') === '1')>Published</option>
                                        <option value="2" @selected((string) old('release_status', $version->release_status ?? '2') === '2')>Draft</option>
                                        <option value="3" @selected((string) old('release_status', $version->release_status ?? '') === '3')>Review</option>
                                        <option value="4" @selected((string) old('release_status', $version->release_status ?? '') === '4')>Approved</option>
                                        <option value="5" @selected((string) old('release_status', $version->release_status ?? '') === '5')>Rejected</option>
                                    </select>
                                    @include('appmanager::admin.partials.w3a_field_error', ['field' => 'release_status'])
                                    @include('appmanager::admin.partials.validation_error', ['field' => 'release_status'])
                                </div>
                            </div>
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label" for="vfMinW3cms">Minimum W3CMS Version <span class="w3a-req">*</span></label>
                                    <input type="text" class="form-control" id="vfMinW3cms" name="minimum_w3cms_version" value="{{ old('minimum_w3cms_version', $version->minimum_w3cms_version ?? '') }}" placeholder="e.g. 3.0.0" autocomplete="off">
                                    @include('appmanager::admin.partials.w3a_field_error', ['field' => 'minimum_w3cms_version'])
                                    @include('appmanager::admin.partials.validation_error', ['field' => 'minimum_w3cms_version'])
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="vfMinPhp">Minimum PHP Version <span class="w3a-req">*</span></label>
                                    <input type="text" class="form-control" id="vfMinPhp" name="minimum_php_version" value="{{ old('minimum_php_version', $version->minimum_php_version ?? '') }}" placeholder="e.g. 8.1" autocomplete="off">
                                    @include('appmanager::admin.partials.w3a_field_error', ['field' => 'minimum_php_version'])
                                    @include('appmanager::admin.partials.validation_error', ['field' => 'minimum_php_version'])
                                </div>
                            </div>
                            <div class="mb-0">
                                <label class="form-label" for="vfReleaseDate">Release Date</label>
                                <input type="text" class="form-control datetimepicker" id="vfReleaseDate" name="release_date" date-format="yyyy-MM-dd HH:mm:ss" placeholder="Select release date" autocomplete="off" value="{{ old('release_date', $isVersionEdit ? optional($version->released_at ?? null)?->format('Y-m-d H:i:s') : now()->timezone(config('app.timezone'))->format('Y-m-d H:i:s')) }}">
                                @include('appmanager::admin.partials.w3a_field_error', ['field' => 'release_date'])
                                @include('appmanager::admin.partials.validation_error', ['fields' => ['released_at', 'release_date']])
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-4 d-flex">
                    <div class="card w3ver-form-card mb-0 flex-grow-1 w3ver-package-card">
                        <div class="card-body d-flex flex-column">
                            <div class="w3a-sec-head mb-3">
                                <span class="w3a-sec-icon w3a-sec-icon--upload"><i class="fa-solid fa-cloud-arrow-up"></i></span>
                                <div>
                                    <h5>Package File @unless($isVersionEdit && filled($version->package_file))<span class="w3a-req">*</span>@endunless</h5>
                                    <p>Upload the installable ZIP package for this version.</p>
                                </div>
                            </div>
                            <div class="w3a-drop w3a-drop--tint w3a-drop--zip dropzone mb-3" id="w3verPkgDrop" data-label="Package ZIP">
                                <div class="dz-message">
                                    <i class="fa-solid fa-cloud-arrow-up w3a-drop-ic w3a-drop-ic--lg"></i>
                                    <span class="w3a-drop-t">Drag &amp; drop package file here or click to browse</span>
                                    <span class="w3a-drop-s">Supported format: .zip&nbsp;&nbsp;|&nbsp;&nbsp;Max size: 500 MB</span>
                                </div>
                            </div>
                            <input type="file" name="package_file" id="vfPkgFile" class="d-none" tabindex="-1" accept=".zip,application/zip,application/x-zip-compressed">
                            <div id="w3verPkgFileList" class="w3a-pkg-files mb-3" aria-live="polite"></div>
                            @if ($isVersionEdit && filled($version->package_file))
                                <div class="w3ver-uploaded-file mb-3" id="w3verExistingPkg" role="status">
                                    <span class="w3ver-uploaded-ic"><i class="fa-solid fa-file-zipper"></i></span>
                                    <span class="w3ver-uploaded-name">{{ basename($version->package_file) }}@if($version->package_size) <span class="text-muted fw-normal">({{ \Modules\AppManager\App\Models\W3app::humanFileSize((int) $version->package_size) }})</span>@endif</span>
                                    <span class="w3ver-uploaded-ok text-success" aria-hidden="true"><i class="fa-solid fa-circle-check"></i></span>
                                </div>
                            @endif
                            @include('appmanager::admin.partials.w3a_field_error', ['field' => 'package_file'])
                            @include('appmanager::admin.partials.validation_error', ['field' => 'package_file'])
                            <div id="w3verPkgDzTpl" class="d-none">
                                <div class="dz-preview w3a-pkg-dz-file">
                                    <span class="w3a-pkg-file-ic"><i class="fa-solid fa-file-zipper"></i></span>
                                    <div class="w3a-pkg-file-body">
                                        <div class="w3a-pkg-file-line">
                                            <span class="dz-filename"><span data-dz-name></span></span>
                                            <span class="dz-size" data-dz-size></span>
                                        </div>
                                        <div class="w3a-pkg-file-progress-row">
                                            <div class="dz-progress"><span class="dz-upload" data-dz-uploadprogress style="width:0%"></span></div>
                                            <span class="w3a-dz-pct">0%</span>
                                        </div>
                                    </div>
                                    <div class="w3a-pkg-file-actions">
                                        <span class="dz-success-mark"><i class="fa-solid fa-circle-check"></i></span>
                                        <a class="dz-remove" href="javascript:undefined;" data-dz-remove title="Remove"><i class="fa-solid fa-xmark"></i></a>
                                    </div>
                                </div>
                            </div>
                            <div class="mt-auto">
                                <div class="mb-0">
                                    <label class="form-label" for="vfChecksum">Checksum (Optional)</label>
                                    <input type="text" class="form-control" id="vfChecksum" name="checksum" placeholder="e.g. a3f5e8d1c9b2…" value="{{ old('checksum', $version->checksum ?? '') }}">
                                    @include('appmanager::admin.partials.w3a_field_error', ['field' => 'checksum'])
                                    @include('appmanager::admin.partials.validation_error', ['field' => 'checksum'])
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card w3ver-form-card w3ver-notes-card mt-3 mb-0">
                <div class="card-body pb-2">
                    <label class="form-label mb-2" for="fReleaseNotes">Release Notes</label>
                    <textarea class="form-control appmanager-ckeditor" id="fReleaseNotes" name="release_notes" rows="10" placeholder="Describe the changes, new features, fixes or improvements in this version…">{!! old('release_notes', $version->release_notes ?? '') !!}</textarea>
                    @include('appmanager::admin.partials.w3a_field_error', ['field' => 'release_notes'])
                    @include('appmanager::admin.partials.validation_error', ['field' => 'release_notes'])
                    <div class="form-text text-muted text-end mt-1"><span id="w3verNotesCount">0</span><span class="w3ver-notes-max"> / 5000</span></div>
                </div>
                <div class="card-footer w3ver-form-foot d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <a href="{{ route('admin.appmanager.versions.index') }}" class="btn w3a-btn-back"><i class="icon-arrow-left"></i> Back to Versions</a>
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="btn w3a-btn-outline" id="w3verSaveDraft">Save as Draft</button>
                        <button type="submit" class="btn w3a-btn-next" id="w3verSave">Save Version</button>
                    </div>
                </div>
            </div>
            </form>

        </div>
    
@endsection
