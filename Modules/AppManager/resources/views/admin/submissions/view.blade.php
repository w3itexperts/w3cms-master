@extends('appmanager::admin.layout.w3apps')

@section('w3apps_main')
@php
    $w3app = $submission->w3app;
    $version = $submission->version;
    $author = $w3app?->author;
    $thumb = $w3app?->fileUrl($w3app?->icon) ?: $w3app?->coverUrl();
    $isDecided = in_array((int) $submission->review_status, [3, 4, 5], true);
@endphp
        <div class="container-fluid w3apps-page w3sd-page" data-w3apps-page="submission-detail" data-w3apps-title="{{ $page_title }}">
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
                        <li class="breadcrumb-item"><a href="{{ route('admin.appmanager.submissions.pending') }}">{{ __('appmanager::appmanager.breadcrumb_pending_submissions') }}</a></li>
                        <li class="breadcrumb-item active"><a href="javascript:void(0)">{{ $breadcrumb_active ?? $page_title }}</a></li>
                    </ol>
                </div>
            </div>

            <div class="w3sd-actions mb-3">
                <a href="{{ route('admin.appmanager.submissions.pending') }}" class="btn btn-light"><i class="icon-arrow-left"></i> Back to List</a>
                @if ($w3app)
                    <a href="{{ route('admin.appmanager.w3apps.view', $w3app->id) }}" class="btn btn-primary"><i class="icon-eye"></i> {{ __('appmanager::appmanager.view') }} W3App</a>
                @endif
            </div>

            <div class="card w3sd-hero mb-3">
                <div class="card-body">
                    <div class="w3sd-hero-grid">
                        <div class="w3sd-hero-left">
                            @if ($thumb)
                                <img class="w3sd-hero-icon" src="{{ $thumb }}" alt="{{ $w3app?->title }}">
                            @endif
                            <div>
                                <div class="w3sd-hero-title">
                                    <h4>{{ $w3app?->title ?? '—' }}</h4>
                                    @if ($version)
                                        <span class="badge">v{{ $version->version }}</span>
                                    @endif
                                </div>
                                <p class="w3sd-hero-desc">{{ $w3app?->excerpt ?? \Illuminate\Support\Str::limit(strip_tags($w3app?->description ?? ''), 200) }}</p>
                                <div class="w3sd-hero-badges">
                                    @if ($w3app)
                                        <span class="badge {{ $w3app->typeBadgeClass() }}">{{ $w3app->typeLabel() }}</span>
                                    @endif
                                    <span class="badge {{ $submission->statusBadgeClass() }}">{{ $submission->statusLabel() }}</span>
                                </div>
                            </div>
                        </div>
                        <div class="w3sd-meta">
                            <div class="w3sd-meta-item">
                                <span class="w3sd-avatar">{{ $author ? strtoupper(substr($author->name, 0, 2)) : '—' }}</span>
                                <div><span class="w3sd-meta-k">Author</span><span class="w3sd-meta-v">{{ $author?->name ?? '—' }}</span></div>
                            </div>
                            <div class="w3sd-meta-item">
                                <span class="w3sd-meta-ic w3sd-meta-ic--blue"><i class="icon-layers"></i></span>
                                <div><span class="w3sd-meta-k">Version</span><span class="w3sd-meta-v">{{ $version?->version ?? '—' }}</span></div>
                            </div>
                            <div class="w3sd-meta-item">
                                <span class="w3sd-meta-ic w3sd-meta-ic--blue"><i class="icon-calendar"></i></span>
                                <div><span class="w3sd-meta-k">Submitted On</span><span class="w3sd-meta-v">{{ $submission->created_at?->format('M j, Y, g:i A') ?? '—' }}</span></div>
                            </div>
                            <div class="w3sd-meta-item">
                                <span class="w3sd-meta-ic w3sd-meta-ic--danger"><i class="icon-clock"></i></span>
                                <div><span class="w3sd-meta-k">Review Age</span><span class="w3sd-meta-v text-danger">{{ $submission->created_at?->diffForHumans() ?? '—' }}</span></div>
                            </div>
                            <div class="w3sd-meta-item">
                                <span class="w3sd-meta-ic w3sd-meta-ic--blue"><i class="icon-folder"></i></span>
                                <div><span class="w3sd-meta-k">W3App Code</span><span class="w3sd-meta-v">{{ $w3app?->code ?? '—' }}</span></div>
                            </div>
                            <div class="w3sd-meta-item">
                                <span class="w3sd-meta-ic"><i class="icon-calendar"></i></span>
                                <div><span class="w3sd-meta-k">Reviewed On</span><span class="w3sd-meta-v">{{ $submission->reviewed_at?->format('M j, Y, g:i A') ?? '—' }}</span></div>
                            </div>
                            <div class="w3sd-meta-item">
                                <span class="w3sd-meta-ic w3sd-meta-ic--warning"><i class="icon-clipboard-list"></i></span>
                                <div><span class="w3sd-meta-k">Review Status</span><span class="badge {{ $submission->statusBadgeClass() }}">{{ $submission->statusLabel() }}</span></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-xl-5">
                    <div class="w3sd-col">
                        <div class="card w3sd-card">
                            <div class="card-header">
                                <h5><span class="w3sd-card-ico"><i class="fa-solid fa-circle-info"></i></span> Product Information</h5>
                            </div>
                            <div class="card-body">
                                <div class="w3sd-kv">
                                    <div class="w3sd-kv-row"><span class="w3sd-k">Slug</span><span class="w3sd-v">{{ $w3app?->slug ?? '—' }}</span></div>
                                    <div class="w3sd-kv-row">
                                        <span class="w3sd-k">Categories</span>
                                        <span class="w3sd-v d-flex flex-wrap gap-1">
                                            @forelse ($w3app?->categories ?? [] as $cat)
                                                <span class="badge w3sd-badge-cat">{{ $cat->title }}</span>
                                            @empty
                                                <span class="text-muted">—</span>
                                            @endforelse
                                        </span>
                                    </div>
                                    <div class="w3sd-kv-row">
                                        <span class="w3sd-k">Dependencies</span>
                                        <span class="w3sd-v d-flex flex-wrap gap-1">
                                            @forelse ($w3app?->dependencies ?? [] as $dep)
                                                <span class="badge w3sd-badge-dep">{{ $dep->dependencyW3app?->title ?? $dep->dependency_w3app_id }} ({{ $dep->dependency_type }})</span>
                                            @empty
                                                <span class="text-muted">—</span>
                                            @endforelse
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        @if ($w3app?->description)
                            <div class="card w3sd-card">
                                <div class="card-header">
                                    <h5><span class="w3sd-card-ico"><i class="fa-regular fa-file-lines"></i></span> Description</h5>
                                </div>
                                <div class="card-body w3sd-desc-text">{!! $w3app->description !!}</div>
                            </div>
                        @endif
                    </div>
                </div>
                <div class="col-xl-7">
                    <div class="w3sd-col">
                        <div class="card w3sd-card">
                            <div class="card-header d-flex align-items-center justify-content-between">
                                <h5><span class="w3sd-card-ico"><i class="icon-shield"></i></span> Package</h5>
                                @if ($version?->package_file)
                                    <span class="w3sd-pkg-ok"><i class="icon-check"></i> Package on file</span>
                                @endif
                            </div>
                            <div class="card-body">
                                @if ($version?->package_file)
                                    <div class="w3sd-pkg-file">
                                        <span><i class="icon-folder"></i> Package: <b>{{ basename($version->package_file) }}</b></span>
                                        @if ($version->package_size)
                                            <span>Size: <b>{{ number_format($version->package_size / 1048576, 2) }} MB</b></span>
                                        @endif
                                        @if ($version->checksum)
                                            <span>Checksum: <b>{{ \Illuminate\Support\Str::limit($version->checksum, 16) }}</b></span>
                                        @endif
                                    </div>
                                @else
                                    <p class="text-muted mb-0">{{ __('appmanager::appmanager.no_package_file') }}</p>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <form method="post" action="{{ route('admin.appmanager.submissions.update', $submission->id) }}" class="card w3sd-card mb-0">
                @csrf
                <div class="card-header">
                    <h5><span class="w3sd-card-ico"><i class="icon-check"></i></span> Decision</h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-lg-12">
                            <label class="form-label fw-semibold" for="w3sdReviewType">Review Type <span class="text-danger">*</span></label>
                            <select class="default-select form-control" id="w3sdReviewType" name="review_type" title="Review Type" @disabled($isDecided)>
                                @foreach (config('appmanager.submission_review_type', []) as $code => $label)
                                    <option value="{{ $code }}" @selected((int) old('review_type', $submission->review_type) === (int) $code)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-lg-5">
                            <label class="form-label fw-semibold">Review Decision <span class="text-danger">*</span></label>
                            <div class="w3sd-choice" role="radiogroup" aria-label="Review decision">
                                @php $decision = (int) old('review_status', $submission->review_status >= 3 ? $submission->review_status : 3); @endphp
                                <label class="w3sd-choice-item w3sd-choice-item--approve">
                                    <input type="radio" name="review_status" value="3" @checked($decision === 3) @disabled($isDecided)>
                                    Approve
                                </label>
                                <label class="w3sd-choice-item w3sd-choice-item--reject">
                                    <input type="radio" name="review_status" value="4" @checked($decision === 4) @disabled($isDecided)>
                                    Reject
                                </label>
                                <label class="w3sd-choice-item w3sd-choice-item--changes">
                                    <input type="radio" name="review_status" value="5" @checked($decision === 5) @disabled($isDecided)>
                                    Request Changes
                                </label>
                            </div>
                        </div>
                        <div class="col-lg-7">
                            <label class="form-label fw-semibold" for="w3sdNotes">Reviewer Notes <span class="text-danger">*</span></label>
                            <div class="w3sd-notes-wrap">
                                <div>
                                    <textarea id="w3sdNotes" name="review_notes" class="form-control w3sd-notes" rows="4" maxlength="1000" placeholder="Add review notes, findings, or feedback…" @disabled($isDecided)>{{ old('review_notes', $submission->review_notes) }}</textarea>
                                    <span class="w3sd-notes-count"><span id="w3sdNotesCount">{{ strlen(old('review_notes', $submission->review_notes ?? '')) }}</span> / 1000</span>
                                </div>
                                @if (! $isDecided)
                                    <div class="w3sd-notes-actions">
                                        <button type="submit" class="btn btn-primary"><i class="icon-check"></i> Submit Decision</button>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
@endsection