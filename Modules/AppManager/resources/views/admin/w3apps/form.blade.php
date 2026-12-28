@extends('appmanager::admin.layout.w3apps')

@section('w3apps_main')

<div class="container-fluid w3apps-page w3app-form-page" data-w3apps-page="{{ isset($w3app) && $w3app->exists ? 'edit-w3app' : 'add-w3app' }}" data-w3apps-title="{{ $page_title }}">

@php
    $w3aValidationStepFields = [
        1 => ['type', 'title', 'slug', 'excerpt', 'description', 'author_id', 'code', 'launching_date', 'status', 'keywords', 'feature_tags', 'is_core', 'is_featured'],
        2 => ['demo_link', 'documentation_link', 'icon', 'preview_image', 'screenshots', 'package_file', 'minimum_w3cms_version', 'minimum_php_version', 'release_notes'],
        3 => ['category_ids', 'category_primary_id'],
        4 => ['parent_id'],
        5 => ['dependencies'],
    ];
    $w3aValidationResumeStep = null;
    if ($errors->any()) {
        foreach ($errors->keys() as $errorKey) {
            $baseField = explode('.', $errorKey)[0];
            foreach ($w3aValidationStepFields as $stepNum => $fields) {
                if (in_array($baseField, $fields, true)) {
                    $w3aValidationResumeStep = $w3aValidationResumeStep === null
                        ? $stepNum
                        : min($w3aValidationResumeStep, $stepNum);
                    break;
                }
            }
        }
    }
    $w3aHasInitialPackage = filled($w3app?->latestVersion?->package_file);
    $w3aShowInitialPackage = ! $w3aHasInitialPackage;
    $jsConfig = [
        'validationResumeStep' => $w3aValidationResumeStep,
        'cancelUrl' => route('admin.appmanager.w3apps.index'),
        'isEdit' => isset($w3app) && $w3app->exists,
        'requiresInitialPackage' => $w3aShowInitialPackage,
        'w3appId' => $w3app->id ?? null,
        'completedStep' => (int) ($wizardCompletedStep ?? 0),
        'wizardStepUrl' => isset($w3app) && $w3app->exists
            ? route('admin.appmanager.w3apps.wizard_step_update', $w3app->id)
            : route('admin.appmanager.w3apps.wizard_step'),
        'wizardDraftUrl' => isset($w3app) && $w3app->exists
            ? route('admin.appmanager.w3apps.wizard_draft_update', $w3app->id)
            : route('admin.appmanager.w3apps.wizard_draft'),
        'wizardCompleteUrl' => isset($w3app) && $w3app->exists
            ? route('admin.appmanager.w3apps.wizard_complete', $w3app->id)
            : null,
        'stepFields' => $w3aValidationStepFields,
        'serverErrors' => $errors->any() ? $errors->getMessages() : [],
        'dependencyTypes' => config('appmanager.dependency_type', []),
        'dependencyTypeBadges' => config('appmanager.dependency_type_badges', []),
    ];
@endphp

@include('appmanager::admin.partials.js_config', ['jsConfig' => $jsConfig])

                        <div class="row page-titles mx-0 mb-3">
                <div class="col-sm-6 p-0">
                    <div class="welcome-text">
                        <h4>{{ $page_title }}</h4>
                        <p class="mb-0" id="w3aSubtitle">{{ $page_tagline }}</p>
                    </div>
                </div>
                <div class="col-sm-6 p-0 justify-content-sm-end mt-2 mt-sm-0 d-flex">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('admin.appmanager.dashboard.index') }}">{{ __('appmanager::appmanager.title_w3apps') }}</a></li>
                        <li class="breadcrumb-item active"><a href="javascript:void(0)" id="w3aCrumbMode">{{ $breadcrumb_active ?? $page_title }}</a></li>
                    </ol>
                </div>
            </div>


<!-- Stepper -->
<div class="card w3a-stepper-card mb-3">
<div class="card-body">
<ul class="w3a-stepper" id="w3aStepper">
<li class="w3a-step is-active" data-step="1"><span class="w3a-dot">1</span><span class="w3a-label">Basic Details</span><span class="w3a-line"></span></li>
<li class="w3a-step" data-step="2"><span class="w3a-dot">2</span><span class="w3a-label">Media &amp; Files</span><span class="w3a-line"></span></li>
<li class="w3a-step" data-step="3"><span class="w3a-dot">3</span><span class="w3a-label">Categories</span><span class="w3a-line"></span></li>
<li class="w3a-step" data-step="4"><span class="w3a-dot">4</span><span class="w3a-label">Hierarchy</span><span class="w3a-line"></span></li>
<li class="w3a-step" data-step="5"><span class="w3a-dot">5</span><span class="w3a-label">Dependencies</span></li>
</ul>
</div>
</div>

<form method="post" action="{{ isset($w3app) ? route('admin.appmanager.w3apps.update', $w3app->id) : route('admin.appmanager.w3apps.store') }}" id="w3aForm" class="w3a-wizard-form" enctype="multipart/form-data" novalidate>
@csrf
<input type="hidden" name="type" id="fType" value="{{ old('type', $w3app->type ?? 'M') }}">
<input type="hidden" name="category_primary_id" id="categoryPrimaryId" value="{{ old('category_primary_id', $categoryPrimaryId ?? '') }}">
<input type="hidden" name="is_core" id="fIsCore" value="{{ old('is_core', ($w3app->is_core ?? false) ? '1' : '0') }}">
<input type="hidden" name="is_featured" id="fIsFeatured" value="{{ old('is_featured', ($w3app->is_featured ?? false) ? '1' : '0') }}">
<input type="hidden" name="is_edit" id="fIsEditFlag" value="{{ isset($w3app) && $w3app->exists ? '1' : '0' }}">
<input type="hidden" name="step" id="w3aStepField" value="">

<!-- Form card -->
<div class="card w3a-form-card mb-3">
<div class="card-body">

<!-- STEP 1: Basic Details -->
<div class="w3a-pane is-active" data-pane="1">
<div class="w3a-sec-head">
<span class="w3a-sec-icon"><i class="icon-note"></i></span>
<div>
<h5>Basic Details</h5>
<p>Enter the core details of your W3App. This will be used for listing, search and identification in the marketplace.</p>
</div>
</div>
<div class="row g-4">
<div class="col-lg-6">
@php
    $w3appIsEdit = isset($w3app) && $w3app->exists;
    $currentType = old('type', $w3app?->type ?? 'M');
    $currentReleaseType = old('release_type', $w3app?->latestVersion?->release_type ?? 'major');
    $currentDevStatus = old('development_status', $w3app?->latestVersion?->development_status ?? ($w3app?->status ?? 'P'));
    $currentRelStatus = (string) old('release_status', $w3app?->latestVersion?->release_status ?? 1);
@endphp
<div class="mb-3">
<label class="form-label">W3App Type <span class="w3a-req">*</span></label>
<div class="row row-cols-1 row-cols-sm-2 row-cols-xl-4 g-2">
<div class="col"><div class="w3a-type{{ $currentType === 'M' ? ' is-active' : '' }}" data-type="M"><span class="w3a-type-ic ic-module"><i class="fa-solid fa-gear"></i></span><span class="w3a-type-tx"><b>Module</b><span>Extend W3CMS with new functionality.</span></span></div></div>
<div class="col"><div class="w3a-type{{ $currentType === 'T' ? ' is-active' : '' }}" data-type="T"><span class="w3a-type-ic ic-theme"><i class="fa-solid fa-display"></i></span><span class="w3a-type-tx"><b>Theme</b><span>Frontend website themes.</span></span></div></div>
<div class="col"><div class="w3a-type{{ $currentType === 'A' ? ' is-active' : '' }}" data-type="A"><span class="w3a-type-ic ic-admin"><i class="fa-solid fa-table-columns"></i></span><span class="w3a-type-tx"><b>Admin Theme</b><span>Admin dashboard themes.</span></span></div></div>
<div class="col"><div class="w3a-type{{ $currentType === 'S' ? ' is-active' : '' }}" data-type="S"><span class="w3a-type-ic ic-solution"><i class="fa-solid fa-layer-group"></i></span><span class="w3a-type-tx"><b>Solution</b><span>Complete business solution.</span></span></div></div>
</div>
@include('appmanager::admin.partials.w3a_field_error', ['field' => 'type'])
</div>
<div class="mb-3">
<label class="form-label" for="fTitle">Title <span class="w3a-req">*</span></label>
<input type="text" class="form-control{{ $w3appIsEdit ? '' : ' MakeSlug' }}" id="fTitle" name="title" placeholder="Enter W3App title" value="{{ old('title', $w3app->title ?? '') }}" @unless($w3appIsEdit) rel="fSlug" @endunless required>
@include('appmanager::admin.partials.w3a_field_error', ['field' => 'title'])
</div>
<div class="mb-3">
<label class="form-label" for="fSlug">Slug <span class="w3a-req">*</span></label>
<input type="text" class="form-control" id="fSlug" name="slug" placeholder="Enter URL slug (e.g. business-core)" value="{{ old('slug', $w3app->slug ?? '') }}" readonly required>
@include('appmanager::admin.partials.w3a_field_error', ['field' => 'slug'])
<div class="form-text text-muted">Use lowercase letters, numbers and hyphens only. This will be used in the URL.</div>
</div>
<div class="mb-3">
<label class="form-label" for="shortDesc">Short Description <span class="w3a-req">*</span></label>
<textarea class="form-control" id="shortDesc" name="excerpt" rows="3" maxlength="200" placeholder="Enter a short description (max 200 characters)">{{ old('excerpt', $w3app->excerpt ?? '') }}</textarea>
@include('appmanager::admin.partials.w3a_field_error', ['field' => 'excerpt'])
<div class="form-text text-muted text-end"><span id="shortCount">0</span> / 200</div>
</div>
<div class="mb-3">
<label class="form-label" for="fDescription">Full Description <span class="w3a-req">*</span></label>
<textarea class="form-control appmanager-ckeditor" id="fDescription" name="description" rows="10" placeholder="Enter detailed description about this W3App (features, benefits, use cases, etc.)">{!! old('description', $w3app->description ?? '') !!}</textarea>
@include('appmanager::admin.partials.w3a_field_error', ['field' => 'description'])
</div>
</div>
<div class="col-lg-6">
<div class="mb-3">
<div class="d-flex justify-content-between align-items-center mb-2">
<label class="form-label mb-0" for="fAuthor">Author <span class="w3a-req">*</span></label>
{{-- <a class="w3a-addlnk" href="{{ route('admin.appmanager.authors.index') }}"><i class="icon-plus"></i> Add New Author</a> --}}
</div>
<select class="default-select form-control" id="fAuthor" name="author_id" required>
<option value="">Select Author</option>
@foreach (($authors ?? []) as $author)
<option value="{{ $author->id }}" @selected((string) old('author_id', $w3app->author_id ?? '') === (string) $author->id)>{{ $author->name }}</option>
@endforeach
</select>
@include('appmanager::admin.partials.w3a_field_error', ['field' => 'author_id'])
</div>
<div class="mb-3">
<label class="form-label" for="fCode">Code <span class="w3a-req">*</span></label>
<input type="text" class="form-control{{ $w3appIsEdit ? ' bg-body-tertiary' : '' }}" id="fCode" name="code" placeholder="Enter unique code (e.g. W3APP-001)" value="{{ old('code', $w3app->code ?? $generatedCode ?? '') }}" required @if($w3appIsEdit) readonly @endif>
@include('appmanager::admin.partials.w3a_field_error', ['field' => 'code'])
@unless($w3appIsEdit)
<div class="form-text text-muted">Generated automatically. You can change this before the W3App is saved.</div>
@endunless
</div>
<div class="mb-3">
<label class="form-label" for="fDate">Launching Date</label>
<input type="text" class="form-control datetimepicker" id="fDate" name="launching_date" date-format="yyyy-MM-dd HH:mm:ss" placeholder="Select launching date" autocomplete="off" value="{{ old('launching_date', $w3appIsEdit ? optional($w3app->launching_date ?? null)?->format('Y-m-d H:i:s') : ($defaultLaunchingDate ?? now()->timezone(config('app.timezone'))->format('Y-m-d H:i:s'))) }}">
@include('appmanager::admin.partials.w3a_field_error', ['field' => 'launching_date'])
</div>
<div class="mb-3">
<div class="row row-cols-1 row-cols-md-2 g-2 p-3 border rounded bg-body-tertiary">
@php
    $isCoreOn = (string) old('is_core', ($w3app->is_core ?? false) ? '1' : '0') === '1';
    $isFeaturedOn = (string) old('is_featured', ($w3app->is_featured ?? false) ? '1' : '0') === '1';
@endphp
<div class="col"><div class="w3a-toggle"><span>Core Product <i class="icon-info w3a-i"></i></span><button class="w3a-sw {{ $isCoreOn ? 'is-on' : '' }}" type="button" id="swIsCore" role="switch" aria-checked="{{ $isCoreOn ? 'true' : 'false' }}"></button></div></div>
<div class="col"><div class="w3a-toggle"><span>Featured (Show on Marketplace) <i class="icon-info w3a-i"></i></span><button class="w3a-sw {{ $isFeaturedOn ? 'is-on' : '' }}" type="button" id="swIsFeatured" role="switch" aria-checked="{{ $isFeaturedOn ? 'true' : 'false' }}"></button></div></div>
</div>
@include('appmanager::admin.partials.w3a_field_error', ['fields' => ['is_core', 'is_featured']])
</div>
<div class="mb-3">
<label class="form-label" for="fStatus">Status <span class="w3a-req">*</span></label>
<select class="default-select form-control" id="fStatus" name="status" required>
@foreach (config('appmanager.w3app_status', []) as $code => $label)
<option value="{{ $code }}" @selected(old('status', $w3app->status ?? 'P') === $code)>{{ $label }}</option>
@endforeach
</select>
@include('appmanager::admin.partials.w3a_field_error', ['field' => 'status'])
</div>
<div class="mb-3">
<label class="form-label" for="kwTags">Keywords</label>
<input type="text" class="form-control" id="kwTags" name="keywords" placeholder="Enter keywords (comma separated)" value="{{ old('keywords', $w3app->keywords ?? '') }}">
@include('appmanager::admin.partials.w3a_field_error', ['field' => 'keywords'])
<div class="form-text text-muted">e.g. business, management, crm, reporting</div>
</div>
<div class="mb-3">
<label class="form-label" for="ftTags">Feature Tags</label>
<input type="text" class="form-control" id="ftTags" name="feature_tags" placeholder="Enter feature tags (comma separated)" value="{{ old('feature_tags', $w3app->feature_tags ?? '') }}">
@include('appmanager::admin.partials.w3a_field_error', ['field' => 'feature_tags'])
<div class="form-text text-muted">e.g. multi-location, api, reporting, dashboard</div>
</div>
</div>
</div>
</div>

<!-- STEP 2: Media & Files -->
@php
    $w3aShotCount = ($screenshotFiles ?? collect())->count();
@endphp
<div class="w3a-pane" data-pane="2">
<div class="w3a-sec-head">
<span class="w3a-sec-icon"><i class="fa-regular fa-image"></i></span>
<div>
<h5>Media &amp; Files</h5>
<p>{{ $w3aShowInitialPackage ? 'Upload and manage media assets, screenshots and the initial installable package for this W3App.' : 'Upload and manage media assets and screenshots for this W3App.' }}</p>
</div>
</div>
<div class="row g-4">
<div class="col-lg-6">
<div class="w3a-panel mb-3">
<div class="w3a-panel-hd">App Media</div>
<div class="w3a-panel-bd">
<div class="row g-3">
<div class="col-md-6 d-flex flex-column">
<div class="w3a-upload-field" id="w3aIconField">
<label class="form-label">App Icon <span class="w3a-req">*</span></label>
@if ($w3app?->icon)
<div class="w3a-existing-media mb-2" data-w3a-existing="icon">
<img src="{{ $w3app->fileUrl($w3app->icon) }}" alt="" class="w3a-existing-media-img">
<span class="small text-muted d-block mt-1">Current icon — upload below to replace</span>
</div>
@endif
<div id="w3aIconDrop" class="w3a-drop w3a-drop--tint dropzone">
<div class="dz-message">
<i class="fa-regular fa-image w3a-drop-ic"></i>
<span class="w3a-drop-t">Upload Icon</span>
<span class="w3a-drop-s">Recommended: 256 × 256 px</span>
<span class="w3a-drop-s">JPG, PNG, SVG, GIF, WEBP, AVIF</span>
</div>
</div>
<input type="file" name="icon" id="iconFile" class="d-none" tabindex="-1" accept=".jpg,.jpeg,.png,.svg,.gif,.webp,.avif,image/*">
@include('appmanager::admin.partials.w3a_field_error', ['field' => 'icon'])
</div>
</div>
<div class="col-md-6 d-flex flex-column">
<div class="w3a-upload-field" id="w3aCoverField">
<label class="form-label">Preview Image (Cover) <span class="w3a-req">*</span></label>
@if ($w3app?->preview_image)
<div class="w3a-existing-media mb-2" data-w3a-existing="cover">
<img src="{{ $w3app->coverUrl() }}" alt="" class="w3a-existing-media-img w3a-existing-media-img--cover">
<span class="small text-muted d-block mt-1">Current cover — upload below to replace</span>
</div>
@endif
<div id="w3aCoverDrop" class="w3a-drop w3a-drop--tint dropzone">
<div class="dz-message">
<i class="fa-regular fa-image w3a-drop-ic"></i>
<span class="w3a-drop-t">Upload Preview Image</span>
<span class="w3a-drop-s">Recommended: 590 × 300 px</span>
<span class="w3a-drop-s">JPG, PNG, SVG, GIF, WEBP, AVIF</span>
</div>
</div>
<input type="file" name="preview_image" id="coverFile" class="d-none" tabindex="-1" accept=".jpg,.jpeg,.png,.svg,.gif,.webp,.avif,image/*">
@include('appmanager::admin.partials.w3a_field_error', ['field' => 'preview_image'])
</div>
</div>
</div>
</div>
</div>
<div class="w3a-panel">
<div class="w3a-panel-hd">Screenshots / Gallery (<span id="shotsCount" data-existing="{{ $w3aShotCount }}">{{ $w3aShotCount }}</span>)</div>
<div class="w3a-panel-bd">
<div class="w3a-upload-field" id="w3aShotsField">
<div id="w3aShotsDrop" class="w3a-drop w3a-drop--tint w3a-drop--wide dropzone">
<div class="dz-message">
<i class="fa-solid fa-cloud-arrow-up w3a-drop-ic w3a-drop-ic--lg"></i>
<span class="w3a-drop-t">Drag &amp; drop screenshots here or click to upload</span>
<span class="w3a-drop-s">Upload multiple images to showcase your W3App</span>
<span class="w3a-chips"><span class="w3a-chip">JPG</span><span class="w3a-chip">PNG</span><span class="w3a-chip">WEBP</span><span class="w3a-chip">GIF</span><span class="w3a-chip">AVIF</span></span>
<span class="w3a-drop-s">Recommended size: 1366 × 768 px&nbsp;&nbsp;|&nbsp;&nbsp;Max file size: 5 MB each</span>
<button type="button" class="btn btn-sm btn-outline-primary mt-2" id="w3aShotsChooseBtn"><i class="icon-upload"></i> Choose Files</button>
</div>
</div>
<input type="file" name="screenshots[]" id="shotsFile" class="d-none" tabindex="-1" accept=".jpg,.jpeg,.png,.svg,.gif,.webp,.avif,image/*" multiple>
<div class="w3a-shot-grid mt-3" id="w3aShotPending"></div>
@if (($screenshotFiles ?? collect())->isNotEmpty())
<div class="d-flex flex-wrap gap-2 mt-2" id="w3aShotExisting">
@foreach ($screenshotFiles as $shot)
<label class="w3a-existing-shot">
<img src="{{ $w3app->fileUrl($shot->file) }}" alt="{{ $shot->title }}" width="96" height="64">
<span class="form-check mt-1 mb-0"><input class="form-check-input" type="checkbox" name="remove_screenshot_ids[]" value="{{ $shot->id }}"> Remove</span>
</label>
@endforeach
</div>
@endif
@include('appmanager::admin.partials.w3a_field_error', ['fields' => ['screenshots'], 'prefix' => 'screenshots'])
</div>
</div>
</div>
</div>
<div class="col-lg-6">
@if ($w3aShowInitialPackage)
<div class="w3a-pkg mb-3" id="w3aInitialPackagePanel">
<div class="w3a-pkg-hd">
<span class="w3a-pkg-ic"><i class="fa-solid fa-box"></i></span>
<div>
<h6>Initial Package Upload <em class="w3a-req">*</em></h6>
<p>Upload the initial installable ZIP package for this W3App.</p>
</div>
</div>
<div class="w3a-pkg-bd">
@php
    $w3aInitialVersion = $w3app?->latestVersion;
@endphp
<div class="w3a-pkg-meta">
<div class="row g-3">
<div class="col-md-6">
<label class="form-label" for="fMinW3cms">Minimum W3CMS Version <span class="w3a-req">*</span></label>
<input type="text" class="form-control" name="minimum_w3cms_version" id="fMinW3cms" value="{{ old('minimum_w3cms_version', $w3aInitialVersion?->minimum_w3cms_version ?? '') }}" placeholder="e.g. 3.0.0" autocomplete="off">
@include('appmanager::admin.partials.w3a_field_error', ['field' => 'minimum_w3cms_version'])
</div>
<div class="col-md-6">
<label class="form-label" for="fMinPhp">Minimum PHP Version <span class="w3a-req">*</span></label>
<input type="text" class="form-control" name="minimum_php_version" id="fMinPhp" value="{{ old('minimum_php_version', $w3aInitialVersion?->minimum_php_version ?? '') }}" placeholder="e.g. 8.1" autocomplete="off">
@include('appmanager::admin.partials.w3a_field_error', ['field' => 'minimum_php_version'])
</div>
<div class="col-12">
<label class="form-label" for="fReleaseNotes">Release Notes</label>
<textarea class="form-control" name="release_notes" id="fReleaseNotes" rows="3" maxlength="5000" placeholder="Describe the changes, new features, fixes or improvements in this version…">{{ old('release_notes', $w3aInitialVersion?->release_notes ?? '') }}</textarea>
@include('appmanager::admin.partials.w3a_field_error', ['field' => 'release_notes'])
</div>
</div>
</div>
<div id="w3aPkgDrop" class="w3a-drop w3a-drop--tint w3a-drop--zip w3a-pkg-drop dropzone" role="button" tabindex="0">
<div class="dz-message" id="w3aZipDropMessage">
<i class="fa-solid fa-file-zipper w3a-drop-ic w3a-drop-ic--zip"></i>
<span class="w3a-drop-t">Drag &amp; drop your package here or click to choose file</span>
<span class="w3a-drop-s">Select the installable ZIP package (first version)</span>
<button type="button" class="btn btn-sm btn-outline-primary mt-2" id="w3aZipChooseBtn"><i class="icon-upload"></i> Choose ZIP File</button>
<span class="w3a-drop-s d-block mt-2 mb-0">Allowed: .zip&nbsp;&nbsp;|&nbsp;&nbsp;Max file size: 100 MB</span>
</div>
</div>
<input type="file" name="package_file" id="zipFile" class="d-none" tabindex="-1" accept=".zip,application/zip,application/x-zip-compressed">
<div class="w3a-pkg-files mt-3" id="w3aPkgFileList" aria-live="polite"></div>
@include('appmanager::admin.partials.w3a_field_error', ['field' => 'package_file'])
</div>
</div>
@endif
<div id="w3aMediaDzTpl" class="d-none">
<div class="dz-preview w3a-media-preview">
<div class="dz-image"><img data-dz-thumbnail alt=""></div>
<a class="dz-remove" href="javascript:undefined;" data-dz-remove title="Remove"><i class="fa-solid fa-xmark"></i></a>
</div>
</div>
<div id="w3aShotDzTpl" class="d-none">
<div class="dz-preview w3a-shot-preview">
<div class="dz-image"><img data-dz-thumbnail alt=""></div>
<a class="dz-remove" href="javascript:undefined;" data-dz-remove title="Remove"><i class="fa-solid fa-xmark"></i></a>
</div>
</div>
<div id="w3aPkgDzTpl" class="d-none">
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
<div class="w3a-panel">
<div class="w3a-panel-hd">Demo &amp; Documentation</div>
<div class="w3a-panel-bd">
<div class="w3a-linkrow">
<span class="w3a-link-ic"><i class="icon-link"></i></span>
<div class="w3a-link-bd">
<label class="form-label">Demo Link</label>
<div class="w3a-inwrap"><input type="text" class="form-control" name="demo_link" placeholder="https://demo.example.com" value="{{ old('demo_link', $w3app->demo_link ?? '') }}"><a href="javascript:void(0);" class="w3a-ext-link" data-w3a-ext="demo_link" title="Open link" aria-label="Open demo link"><i class="fa-solid fa-arrow-up-right-from-square"></i></a></div>
@include('appmanager::admin.partials.w3a_field_error', ['field' => 'demo_link'])
</div>
</div>
<div class="w3a-linkrow">
<span class="w3a-link-ic"><i class="icon-book"></i></span>
<div class="w3a-link-bd">
<label class="form-label">Documentation Link</label>
<div class="w3a-inwrap"><input type="text" class="form-control" name="documentation_link" placeholder="https://docs.example.com" value="{{ old('documentation_link', $w3app->documentation_link ?? '') }}"><a href="javascript:void(0);" class="w3a-ext-link" data-w3a-ext="documentation_link" title="Open link" aria-label="Open documentation link"><i class="fa-solid fa-arrow-up-right-from-square"></i></a></div>
@include('appmanager::admin.partials.w3a_field_error', ['field' => 'documentation_link'])
</div>
</div>
</div>
</div>
</div>
</div>
</div>

<!-- STEP 3: Categories -->
<div class="w3a-pane" data-pane="3">
<div class="w3a-sec-head">
<span class="w3a-sec-icon"><i class="icon-layers"></i></span>
<div>
<h5>Categories</h5>
<p>Assign one or more categories to help users discover this W3App in the marketplace.</p>
</div>
</div>
<div class="row g-4">
<div class="col-lg-6">
<label class="form-label w3a-cat-lb" for="w3aCatSearch">Select Categories <span class="w3a-req">*</span></label>
<div id="w3aCatErrorSlot" class="w3a-field-error text-danger small mb-2" data-w3a-error-for="category_ids"></div>
@include('appmanager::admin.partials.w3a_field_error', ['field' => 'category_primary_id'])
<div class="w3a-tree" id="w3aCatTree">
<div class="w3a-tree-search">
<div class="w3a-search"><i class="icon-magnifier"></i><input type="search" class="form-control form-control-sm" id="w3aCatSearch" placeholder="Search category..." autocomplete="off"></div>
</div>
<div class="w3a-tree-list">
@if (($categoryRoots ?? collect())->isNotEmpty())
@include('appmanager::admin.w3apps.partials.wizard_category_blocks', [
    'categoryRoots' => $categoryRoots,
    'selectedCategoryIds' => $selectedCategoryIds ?? [],
    'categoryPrimaryId' => $categoryPrimaryId ?? null,
])
@else
<p class="text-muted small px-2 py-3 mb-0">No active categories found. Add categories under App Manager first.</p>
@endif
</div>
</div>
</div>
<div class="col-lg-6">
<div class="w3a-sub-hd mb-2">Selected Categories (<span id="w3aCatCount">0</span>)</div>
<div class="w3a-sel mb-3 sorter-list" id="w3aSelList"></div>
<div class="w3a-guide">
<div class="w3a-guide-hd"><i class="icon-info"></i> Category Guidelines</div>
<ul>
<li>Select one or more relevant categories for this W3App.</li>
<li>Choose a <b>Primary</b> category that best represents the product.</li>
<li>Set <b>Sort order</b> per selected category (saved with the category assignment).</li>
<li>Categories improve visibility and help users find your W3App in the marketplace.</li>
</ul>
</div>
</div>
</div>
</div>

<!-- STEP 4: Hierarchy -->
<div class="w3a-pane" data-pane="4">
<div class="w3a-sec-head">
<span class="w3a-sec-icon"><i class="fa-solid fa-sitemap"></i></span>
<div>
<h5>Hierarchy</h5>
<p>Define the position of this W3App in the product structure (parent and child relationship).</p>
</div>
</div>
<div class="row g-4">
<div class="col-lg-6">
<div class="mb-3">
<label class="form-label" for="fParent">Parent W3App <i class="icon-info w3a-i"></i></label>
<select class="default-select form-control" id="fParent" name="parent_id">
<option value="">(None - root level)</option>
@foreach (($parentOptions ?? []) as $parentOption)
<option value="{{ $parentOption->id }}" data-title="{{ $parentOption->title }}" @selected((string) old('parent_id', $currentParentId ?? '') === (string) $parentOption->id)>{{ $parentOption->title }}</option>
@endforeach
</select>
@include('appmanager::admin.partials.w3a_field_error', ['field' => 'parent_id'])
</div>
<div class="w3a-guide mt-1">
<div class="w3a-guide-hd"><i class="icon-info"></i> Hierarchy Guidelines</div>
<ul>
<li>Select a parent W3App to place this product under an existing one.</li>
<li>Leave it empty to add it as a root-level W3App (main product).</li>
</ul>
</div>
</div>
<div class="col-lg-6">
<div class="w3a-panel w3a-panel--preview">
<div class="w3a-panel-hd">Hierarchy Preview</div>
<div class="w3a-panel-bd">
<div class="w3a-hr-tree" id="w3aHrTree">
<div class="w3a-hr-block" id="w3aHrParentBlock">
<div class="w3a-hr w3a-hr--row" id="w3aHrParentRow">
<span class="w3a-hr-chev-spacer" aria-hidden="true"></span>
<i class="fa-solid fa-folder w3a-hr-ic c-primary" aria-hidden="true"></i>
<b class="w3a-hr-tx" id="w3aHrParentLabel">{{ $w3app?->parent?->title ?: '(None - root level)' }}</b>
</div>
<div class="w3a-hr-children" id="w3aHrCurrentWrap">
<div class="w3a-hr w3a-hr--row is-current">
<span class="w3a-hr-chev-spacer" aria-hidden="true"></span>
<i class="fa-solid fa-cube w3a-hr-ic c-primary" aria-hidden="true"></i>
<span class="w3a-hr-tx" id="w3aHrCurrentLabel">{{ old('title', $w3app?->title ?? 'Current W3App') }} <em>(Current)</em></span>
</div>
@forelse (($childW3apps ?? collect()) as $child)
<div class="w3a-hr w3a-hr--row">
<span class="w3a-hr-chev-spacer" aria-hidden="true"></span>
<i class="fa-solid fa-cube w3a-hr-ic c-info" aria-hidden="true"></i>
<span class="w3a-hr-tx">{{ $child->title }}</span>
</div>
@empty
@endforelse
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>

<!-- STEP 5: Dependencies -->
<div class="w3a-pane" data-pane="5">
@php
    $depLookup = collect($dependencyOptions ?? [])->keyBy('id');
    $depRows = [];
    if (is_array(old('dependencies'))) {
        foreach (old('dependencies') as $oldDep) {
            $depId = (int) ($oldDep['dependency_w3app_id'] ?? 0);
            $related = $depLookup->get($depId);
            $depRows[] = [
                'dependency_w3app_id' => $depId,
                'dependency_type' => $oldDep['dependency_type'] ?? 'R',
                'minimum_version' => $oldDep['minimum_version'] ?? '',
                'maximum_version' => $oldDep['maximum_version'] ?? '',
                'notes' => $oldDep['notes'] ?? '',
                'title' => $related->title ?? ('#'.$depId),
                'code' => $related->code ?? '',
            ];
        }
    } else {
        foreach ($existingDependencies ?? [] as $dep) {
            $related = $dep->dependencyW3app;
            $depRows[] = [
                'dependency_w3app_id' => $dep->dependency_w3app_id,
                'dependency_type' => $dep->dependency_type,
                'minimum_version' => $dep->minimum_version ?? '',
                'maximum_version' => $dep->maximum_version ?? '',
                'notes' => $dep->notes ?? '',
                'title' => $related->title ?? ('#'.$dep->dependency_w3app_id),
                'code' => $related->code ?? '',
            ];
        }
    }
@endphp
<div class="w3a-sec-head">
<span class="w3a-sec-icon"><i class="icon-link"></i></span>
<div>
<h5>Dependencies</h5>
<p>Record required, optional, and conflict relationships with other W3Apps.</p>
</div>
</div>
<div class="row g-4">
<div class="col-xl-5">
<div class="card h-auto w3a-panel">
<div class="card-header">
<h4 class="card-title mb-0" id="w3aDepFormTitle">Add Dependency</h4>
</div>
<div class="card-body">
<div class="mb-3">
<label class="form-label">Dependency Type <span class="w3a-req">*</span></label>
<div class="w3a-seg" id="w3aDepType">
@foreach (config('appmanager.dependency_type', []) as $depCode => $depLabel)
<button class="w3a-segbtn{{ $loop->first ? ' is-active' : '' }}" type="button" data-dep-type="{{ $depCode }}" data-dep-label="{{ $depLabel }}" data-dep-class="{{ config('appmanager.dependency_type_badges.'.$depCode) }}"><i class="fa-solid {{ $depCode === 'R' ? 'fa-circle-check' : ($depCode === 'O' ? 'fa-circle-plus' : 'fa-circle-xmark') }}"></i> {{ $depLabel }}</button>
@endforeach
</div>
</div>
<div class="mb-3">
<label class="form-label" for="w3aDepSelect">Select Dependency <span class="w3a-req">*</span></label>
<select class="default-select form-control" id="w3aDepSelect">
<option value="">Search and select W3App...</option>
@foreach (($dependencyOptions ?? []) as $depOption)
<option value="{{ $depOption->id }}" data-code="{{ $depOption->code }}" data-title="{{ $depOption->title }}">{{ $depOption->title }}</option>
@endforeach
</select>
</div>
<div class="mb-3">
<div class="row g-3">
<div class="col-md-6">
<label class="form-label" for="w3aDepMin">Minimum Version <span class="text-muted">(Optional)</span></label>
<input type="text" class="form-control" id="w3aDepMin" placeholder="e.g. 1.0.0">
</div>
<div class="col-md-6">
<label class="form-label" for="w3aDepMax">Maximum Version <span class="text-muted">(Optional)</span></label>
<input type="text" class="form-control" id="w3aDepMax" placeholder="e.g. 2.0.0">
</div>
</div>
</div>
<div class="mb-3">
<label class="form-label" for="depNote">Dependency Note</label>
<textarea class="form-control" id="depNote" rows="4" maxlength="250" placeholder="Enter any additional notes (optional)"></textarea>
<div class="form-text text-muted text-end"><span id="depCount">0</span> / 250</div>
</div>
<button class="btn w3a-btn-outline" id="w3aDepAdd" type="button"><i class="icon-plus"></i> <span id="w3aDepAddLabel">Add Dependency</span></button>
<button class="btn btn-light d-none" id="w3aDepCancel" type="button">Cancel Edit</button>
@include('appmanager::admin.partials.w3a_field_error', ['field' => 'dependencies'])
</div>
</div>
</div>
<div class="col-xl-7">
<div class="card h-auto w3a-panel">
<div class="card-header">
<h4 class="card-title mb-0">Added Dependencies</h4>
</div>
<div class="card-body">
<div class="table-responsive">
<table class="table table-responsive-md mb-0">
<thead>
<tr>
<th><strong>#</strong></th>
<th><strong>Dependency</strong></th>
<th><strong>Type</strong></th>
<th><strong>Minimum Version</strong></th>
<th><strong>Maximum Version</strong></th>
<th><strong>Note</strong></th>
<th class="text-center"><strong>Actions</strong></th>
</tr>
</thead>
<tbody id="w3aDepBody">
@forelse ($depRows as $index => $depRow)
@php
    $depType = $depRow['dependency_type'];
    $depMin = trim((string) ($depRow['minimum_version'] ?? ''));
    $depMax = trim((string) ($depRow['maximum_version'] ?? ''));
@endphp
<tr data-dep-row data-index="{{ $index }}" data-dep-id="{{ $depRow['dependency_w3app_id'] }}" data-dep-type="{{ $depType }}" data-title="{{ $depRow['title'] }}" data-code="{{ $depRow['code'] }}" data-min="{{ $depMin }}" data-max="{{ $depMax }}" data-notes="{{ $depRow['notes'] }}">
<td class="w3a-dep-no">{{ $index + 1 }}</td>
<td>
<div class="d-flex align-items-center gap-2">
<i class="fa-solid fa-cube text-info"></i>
<div>
<div class="fw-semibold">{{ $depRow['title'] }}</div>
@if ($depRow['code'])<small class="text-muted">Code: {{ $depRow['code'] }}</small>@endif
</div>
</div>
<input type="hidden" name="dependencies[{{ $index }}][dependency_w3app_id]" value="{{ $depRow['dependency_w3app_id'] }}">
<input type="hidden" name="dependencies[{{ $index }}][dependency_type]" value="{{ $depType }}">
<input type="hidden" name="dependencies[{{ $index }}][minimum_version]" value="{{ $depMin }}">
<input type="hidden" name="dependencies[{{ $index }}][maximum_version]" value="{{ $depMax }}">
<input type="hidden" name="dependencies[{{ $index }}][notes]" value="{{ $depRow['notes'] }}">
</td>
<td><span class="badge {{ config('appmanager.dependency_type_badges.'.$depType, 'bg-secondary-subtle text-secondary') }}">{{ config('appmanager.dependency_type.'.$depType, $depType) }}</span></td>
<td>{{ $depMin !== '' ? $depMin : 'No minimum' }}</td>
<td>{{ $depMax !== '' ? $depMax : 'No maximum' }}</td>
<td>{{ $depRow['notes'] !== '' ? $depRow['notes'] : '—' }}</td>
<td class="text-center text-nowrap">
<button type="button" class="btn btn-primary shadow btn-xs sharp me-1 w3a-dep-edit" title="Edit"><i class="icon-pencil"></i></button>
<button type="button" class="btn btn-danger shadow btn-xs sharp w3a-dep-remove" title="Remove"><i class="icon-trash-2"></i></button>
</td>
</tr>
@empty
<tr id="w3aDepEmpty"><td colspan="7" class="text-muted text-center py-3">No dependencies added.</td></tr>
@endforelse
</tbody>
</table>
</div>
</div>
</div>
<div class="w3a-guide mt-3">
<div class="w3a-guide-hd"><i class="icon-info"></i> Dependency Guidelines</div>
<ul>
<li>Required dependencies must be installed and active, and their version must fall inside the minimum and maximum when those are set.</li>
<li>Optional dependencies are recorded for reference. They do not block installation, activation, deactivation, or deletion.</li>
<li>A conflict blocks installation when that W3App is installed inside the given version range. Leave both versions empty to conflict with every version.</li>
<li>Minimum and maximum versions are optional. Leave a boundary empty when it should not be restricted.</li>
<li>A W3App cannot depend on itself, and required dependencies cannot form a circle.</li>
</ul>
</div>
</div>
</div>
</div>

<!-- Footer actions -->
<div class="w3a-actions">
<button class="btn w3a-btn-cancel" id="w3aCancel" type="button">Cancel</button>
<button class="btn w3a-btn-draft" id="w3aDraft" type="button">Save Draft</button>
<button class="btn w3a-btn-back d-none" id="w3aBack" type="button"><i class="fa-solid fa-arrow-left"></i> Back</button>
<button class="btn w3a-btn-next" id="w3aNext" type="button">Save &amp; Next <i class="icon-arrow-right"></i></button>
<button class="btn w3a-btn-next d-none" id="w3aSubmit" type="submit" name="save_action" value="publish">Submit <i class="icon-check"></i></button>
</div>

</div>
</div>
</form>

</div>

@endsection

