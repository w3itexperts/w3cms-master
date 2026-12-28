@extends('appmanager::admin.layout.w3apps')

@section('w3apps_main')


        <div class="container-fluid w3apps-page w3detail-page" data-w3apps-page="w3app-detail" data-w3apps-title="{{ $page_title }}">
                        <div class="row page-titles mx-0 mb-3">
                <div class="col-sm-6 p-0">
                    <div class="welcome-text">
                        <h4>{{ $page_title }}</h4>
                        <p class="mb-0">{{ $page_tagline }}</p>
                    </div>
                </div>
                <div class="col-sm-6 p-0 justify-content-sm-end mt-2 mt-sm-0 d-flex">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('admin.appmanager.dashboard.index') }}">{{ __('appmanager::appmanager.breadcrumb_w3apps') }}</a></li>
                        <li class="breadcrumb-item"><a href="javascript:void(0)">{{ $page_title }}</a></li>
                        <li class="breadcrumb-item active"><a href="javascript:void(0)">{{ $breadcrumb_active ?? '' }}</a></li>
                    </ol>
                </div>
            </div>

            <div class="w3d-stack">

                <section class="w3d-card w3d-hero">
                    @php $heroIcon = $w3app->fileUrl($w3app->icon) ?: $w3app->coverUrl(); @endphp
                    @if ($heroIcon)
                        <img class="w3d-hero-icon" src="{{ $heroIcon }}" alt="{{ $w3app->title }}">
                    @else
                        <div class="w3d-hero-icon w3d-media-empty">No icon</div>
                    @endif
                    <div class="w3d-hero-main">
                        <div class="w3d-hero-title">
                            <h5>{{ $w3app->title }}</h5>
                            <span class="badge {{ $w3app->typeBadgeClass() }}">{{ $w3app->typeLabel() }}</span>
                        </div>
                        <div class="w3d-hero-meta">
                            <span>Code: <b>{{ $w3app->code }}</b></span>
                            <span>Author: <b>{{ $w3app->author->name ?? '—' }}</b></span>
                            <span>Status: <span class="badge {{ $w3app->statusBadgeClass() }}">{{ $w3app->statusLabel() }}</span></span>
                        </div>
                    </div>
                    <div class="w3d-hero-actions">
                        <a class="btn btn-primary btn-sm" href="{{ route('admin.appmanager.w3apps.edit', $w3app->id) }}"><i class="icon-pencil"></i> {{ __('appmanager::appmanager.edit') }}</a>
                        <a class="btn btn-danger btn-sm deleteRecord" href="{{ route('admin.appmanager.w3apps.destroy', $w3app->id) }}" data-alert_text="{{ __('appmanager::appmanager.confirm_delete_w3app') }}"><i class="icon-trash-2"></i> {{ __('appmanager::appmanager.delete') }}</a>
                    </div>
                    <div class="w3d-hero-stats">
                        <div class="w3d-stat">
                            <span class="w3d-stat-ic w3d-stat-ic--star"><i class="fa-regular fa-star"></i></span>
                            <div><div class="w3d-stat-val">{{ $ratingTotal > 0 ? number_format($ratingAvg, 1) : '—' }}</div><div class="w3d-stat-lbl">Rating</div></div>
                        </div>
                        <div class="w3d-stat">
                            <span class="w3d-stat-ic w3d-stat-ic--dl"><i class="fa-solid fa-download"></i></span>
                            <div><div class="w3d-stat-val">{{ number_format($w3app->downloads_count) }}</div><div class="w3d-stat-lbl">Downloads</div></div>
                        </div>
                        <div class="w3d-stat">
                            <span class="w3d-stat-ic w3d-stat-ic--rv"><i class="fa-regular fa-comment-dots"></i></span>
                            <div><div class="w3d-stat-val">{{ number_format($w3app->user_reviews_count) }}</div><div class="w3d-stat-lbl">Reviews</div></div>
                        </div>
                    </div>
                </section>

                <div class="w3d-row w3d-row--info">
                    <section class="w3d-card">
                        <div class="w3d-sec-h"><i class="fa-solid fa-circle-info"></i><div><h6>Basic Information</h6></div></div>
                        <div class="w3d-kv">
                            <div class="w3d-kv-row"><span class="w3d-k">Title</span><span class="w3d-v">{{ $w3app->title }}</span></div>
                            <div class="w3d-kv-row"><span class="w3d-k">Code</span><span class="w3d-v">{{ $w3app->code }}</span></div>
                            <div class="w3d-kv-row"><span class="w3d-k">Slug</span><span class="w3d-v">{{ $w3app->slug }}</span></div>
                            <div class="w3d-kv-row"><span class="w3d-k">Type</span><span class="w3d-v"><span class="badge {{ $w3app->typeBadgeClass() }}">{{ $w3app->typeLabel() }}</span></span></div>
                            <div class="w3d-kv-row"><span class="w3d-k">Core Product</span><span class="w3d-v"><span class="badge {{ $w3app->is_core ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">{{ $w3app->is_core ? 'Yes' : 'No' }}</span></span></div>
                            <div class="w3d-kv-row"><span class="w3d-k">Featured (Marketplace)</span><span class="w3d-v"><span class="badge {{ $w3app->is_featured ? 'bg-info-subtle text-info' : 'bg-secondary-subtle text-secondary' }}">{{ $w3app->is_featured ? 'Yes' : 'No' }}</span></span></div>
                            <div class="w3d-kv-row"><span class="w3d-k">Launching Date</span><span class="w3d-v">{{ $w3app->launching_date?->format('d M Y') ?? '—' }}</span></div>
                            <div class="w3d-kv-row"><span class="w3d-k">Current Version</span><span class="w3d-v"><span class="badge bg-secondary-subtle text-secondary">{{ $w3app->latestVersion->version ?? '—' }}</span></span></div>
                        </div>
                    </section>
                    <section class="w3d-card">
                        <div class="w3d-sec-h"><i class="fa-regular fa-file-lines"></i><div><h6>Description</h6></div></div>
                        @php
                            $keywordTags = array_values(array_filter(array_map('trim', preg_split('/\s*,\s*/', (string) ($w3app->keywords ?? '')))));
                            $featureTags = array_values(array_filter(array_map('trim', preg_split('/\s*,\s*/', (string) ($w3app->feature_tags ?? '')))));
                        @endphp
                        <div class="w3d-desc">{!! $w3app->description ?: '<span class="text-muted">—</span>' !!}</div>
                        <div class="w3d-kd-h"><i class="fa-solid fa-pen"></i> Key Details</div>
                        <div class="w3d-kd">
                            <div class="w3d-kd-row"><i class="fa-solid fa-user-group"></i><span class="w3d-kd-k">Keywords</span><div class="w3detail-tags">@forelse($keywordTags as $tag)<span class="badge rounded-pill bg-primary-subtle text-primary">{{ $tag }}</span>@empty<span class="text-muted">—</span>@endforelse</div></div>
                            <div class="w3d-kd-row"><i class="fa-solid fa-layer-group"></i><span class="w3d-kd-k">Feature Tags</span><div class="w3detail-tags">@forelse($featureTags as $tag)<span class="badge rounded-pill bg-primary-subtle text-primary">{{ $tag }}</span>@empty<span class="text-muted">—</span>@endforelse</div></div>
                            <div class="w3d-kd-row"><i class="fa-solid fa-link"></i><span class="w3d-kd-k">Demo Link</span>@if($w3app->demo_link)<a class="w3detail-link" href="{{ $w3app->demo_link }}" target="_blank" rel="noopener"><i class="fa-solid fa-arrow-up-right-from-square"></i> {{ $w3app->demo_link }}</a>@else<span class="text-muted">—</span>@endif</div>
                            <div class="w3d-kd-row"><i class="fa-solid fa-book"></i><span class="w3d-kd-k">Documentation</span>@if($w3app->documentation_link)<a class="w3detail-link" href="{{ $w3app->documentation_link }}" target="_blank" rel="noopener"><i class="fa-regular fa-copy"></i> {{ $w3app->documentation_link }}</a>@else<span class="text-muted">—</span>@endif</div>
                        </div>
                    </section>
                </div>

                @php
                    $screenshotFiles = $w3app->screenshotFiles;
                    $supportingFiles = $w3app->supportingFiles;
                    $packageFiles = $w3app->versions->filter(fn ($v) => filled($v->package_file));
                @endphp
                <div class="w3d-row w3d-row--media">
                    <section class="w3d-card">
                        <div class="w3d-sec-h"><i class="icon-picture"></i><div><h6>Media &amp; Assets</h6><p>Product branding, cover image and screenshots.</p></div></div>
                        <div class="w3d-media-top">
                            <figure class="w3d-media-item">
                                @if ($w3app->icon)
                                    <img src="{{ $w3app->fileUrl($w3app->icon) }}" alt="App Icon">
                                    <figcaption><b>App Icon</b><br>{{ basename($w3app->icon) }}</figcaption>
                                @else
                                    <div class="w3d-media-empty">No icon uploaded.</div>
                                    <figcaption><b>App Icon</b></figcaption>
                                @endif
                            </figure>
                            <figure class="w3d-media-item w3d-media-cover">
                                @if ($w3app->coverUrl())
                                    <img src="{{ $w3app->coverUrl() }}" alt="Cover Image (Banner)">
                                    <figcaption><b>Cover Image (Banner)</b><br>{{ basename($w3app->preview_image) }}</figcaption>
                                @else
                                    <div class="w3d-media-empty">No cover image uploaded.</div>
                                    <figcaption><b>Cover Image (Banner)</b></figcaption>
                                @endif
                            </figure>
                        </div>
                        <div class="w3d-ss-label">Screenshots ({{ $screenshotFiles->count() }})</div>
                        @if ($screenshotFiles->isNotEmpty())
                        <div class="w3detail-ss" id="w3detailScreenshots">
                            <button type="button" class="w3detail-ss-prev" aria-label="Previous"><i class="icon-arrow-left"></i></button>
                            <div class="w3detail-ss-track">
                                @foreach ($screenshotFiles as $shot)
                                    <img src="{{ $w3app->fileUrl($shot->file) }}" alt="{{ $shot->title }}">
                                @endforeach
                            </div>
                            <button type="button" class="w3detail-ss-next" aria-label="Next"><i class="icon-arrow-right"></i></button>
                        </div>
                        <div class="w3detail-ss-dots">
                            @foreach ($screenshotFiles as $shot)
                                <span class="{{ $loop->first ? 'is-active' : '' }}"></span>
                            @endforeach
                        </div>
                        @else
                        <p class="text-muted mb-0">No screenshots uploaded.</p>
                        @endif
                    </section>
                    <section class="w3d-card w3d-files">
                        <div class="w3d-sec-h"><i class="fa-regular fa-folder"></i><div><h6>Supporting Files <span class="w3d-count">({{ $supportingFiles->count() + $packageFiles->count() }})</span></h6></div></div>
                        @forelse ($supportingFiles as $file)
                            @php $ext = strtoupper(pathinfo($file->file, PATHINFO_EXTENSION) ?: 'FILE'); @endphp
                            <a class="w3d-file text-decoration-none" href="{{ $w3app->fileUrl($file->file) }}" target="_blank" rel="noopener">
                                <span class="w3d-ftype w3d-ftype--{{ strtolower($ext) }}">{{ $ext }}</span>
                                <div class="w3d-file-tx"><span>{{ $file->title }}</span><small>{{ \Modules\AppManager\App\Models\W3app::humanFileSize($file->size) }}</small></div>
                            </a>
                        @empty
                        @endforelse
                        @foreach ($packageFiles as $version)
                            <a class="w3d-file text-decoration-none" href="{{ $w3app->fileUrl($version->package_file) }}" target="_blank" rel="noopener">
                                <span class="w3d-ftype w3d-ftype--zip">ZIP</span>
                                <div class="w3d-file-tx"><span>{{ basename($version->package_file) }}</span><small>{{ \Modules\AppManager\App\Models\W3app::humanFileSize((int) $version->package_size) }} · v{{ $version->version }}</small></div>
                            </a>
                        @endforeach
                        @if ($supportingFiles->isEmpty() && $packageFiles->isEmpty())
                            <p class="text-muted mb-0">No supporting files uploaded.</p>
                        @endif
                    </section>
                </div>

                <section class="w3d-card">
                    <div class="w3d-sec-h"><i class="icon-layers"></i><div><h6>Versions &amp; Releases</h6><p>All available versions and their release information.</p></div></div>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0 w3d-table">
                            <thead><tr>
                                <th>Version</th><th>Release Type</th><th>Development Status</th><th>Release Status</th><th>Release Date</th><th>Package File</th><th>Notes</th>
                            </tr></thead>
                            <tbody>
                                @forelse ($w3app->versions->sortByDesc('created_at') as $version)
                                    <tr>
                                        <td>{{ $version->version }}</td>
                                        <td><span class="badge {{ $version->releaseTypeBadgeClass() }}">{{ $version->releaseTypeLabel() }}</span></td>
                                        <td><span class="badge {{ $version->developmentStatusBadgeClass() }}">{{ $version->developmentStatusLabel() }}</span></td>
                                        <td><span class="badge {{ $version->releaseStatusBadgeClass() }}">{{ $version->releaseStatusLabel() }}</span></td>
                                        <td>{{ $version->released_at?->format('M j, Y') ?? '—' }}</td>
                                        <td>
                                            @if ($version->package_file)
                                                <a href="{{ $w3app->fileUrl($version->package_file) }}" class="w3detail-pkg" target="_blank" rel="noopener"><i class="fa-solid fa-download"></i> {{ basename($version->package_file) }}@if($version->package_size)<small>({{ \Modules\AppManager\App\Models\W3app::humanFileSize((int) $version->package_size) }})</small>@endif</a>
                                            @else
                                                —
                                            @endif
                                        </td>
                                        <td>{{ $version->release_notes ? \Illuminate\Support\Str::limit(strip_tags($version->release_notes), 120) : '—' }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="7" class="text-muted">No versions recorded yet.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>

                <div class="w3d-row w3d-row--split">
                    <section class="w3d-card">
                        <div class="w3d-sec-h"><i class="icon-layers"></i><div><h6>Categories</h6><p>Assigned categories and product position in the taxonomy.</p></div></div>
                        <ul class="w3d-tree">
                            @php $sortedCategories = $w3app->categories->sortBy(fn ($c) => $c->pivot->sort_order); @endphp
                            @forelse ($sortedCategories as $category)
                                <li>
                                    <span class="w3d-tree-row {{ $category->pivot->is_primary ? 'is-current' : '' }}">
                                        <span class="w3d-tree-spacer" aria-hidden="true"></span>
                                        <i class="fa-solid fa-cube"></i> {{ $category->title }}
                                        @if ($category->pivot->is_primary)
                                            <span class="badge bg-primary-subtle text-primary ms-1">Primary</span>
                                        @endif
                                    </span>
                                </li>
                            @empty
                                <li><span class="w3d-tree-row text-muted">No categories assigned.</span></li>
                            @endforelse
                        </ul>
                    </section>
                    <section class="w3d-card">
                        <div class="w3d-sec-h"><i class="fa-solid fa-sitemap"></i><div><h6>Hierarchy</h6><p>Product hierarchy: parent and children.</p></div></div>
                        @php
                            $hierarchyPath = $w3app->parent
                                ? $w3app->parent->title.' &gt; '.$w3app->title
                                : $w3app->title;
                        @endphp
                        <div class="w3d-kv w3d-kv--hier">
                            <div class="w3d-kv-row"><span class="w3d-k">Parent</span><span class="w3d-v">@if($w3app->parent)<a href="{{ route('admin.appmanager.w3apps.view', $w3app->parent->id) }}">{{ $w3app->parent->title }}</a>@else<span class="text-muted">(Root level)</span>@endif</span></div>
                            <div class="w3d-kv-row"><span class="w3d-k">Path</span><span class="w3d-v">{!! $hierarchyPath !!}</span></div>
                        </div>
                        <div class="w3d-child-lbl">Direct Children ({{ $w3app->children->count() }})</div>
                        <div class="w3d-children">
                            @forelse ($w3app->children as $child)
                                <a href="{{ route('admin.appmanager.w3apps.view', $child->id) }}" class="w3d-child"><i class="fa-solid fa-cube"></i> {{ $child->title }}</a>
                            @empty
                                <span class="text-muted small">No child W3Apps.</span>
                            @endforelse
                        </div>
                    </section>
                </div>

                <section class="w3d-card">
                    <div class="w3d-sec-h"><i class="icon-link"></i><div><h6>Dependencies</h6><p>Required and optional dependencies with version constraints.</p></div></div>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0 w3d-table">
                            <thead><tr>
                                <th>Dependency</th><th>Minimum Version</th><th>Maximum Version</th><th>Type</th><th>Status</th><th>Description</th>
                            </tr></thead>
                            <tbody>
                                @forelse ($w3app->dependencies as $dependency)
                                    <tr>
                                        <td>
                                            @if ($dependency->dependencyW3app)
                                                <a href="{{ route('admin.appmanager.w3apps.view', $dependency->dependencyW3app->id) }}">{{ $dependency->dependencyW3app->title }}</a>
                                                @if ($dependency->dependencyW3app->code)
                                                    <div class="small text-muted">{{ $dependency->dependencyW3app->code }}</div>
                                                @endif
                                            @else
                                                —
                                            @endif
                                        </td>
                                        <td>{{ $dependency->minimum_version ?: '—' }}</td>
                                        <td>{{ $dependency->maximum_version ?: '—' }}</td>
                                        <td><span class="badge {{ $dependency->typeBadgeClass() }}">{{ $dependency->typeLabel() }}</span></td>
                                        <td>
                                            @if ($dependency->dependencyW3app)
                                                <span class="badge {{ $dependency->dependencyW3app->statusBadgeClass() }}">{{ $dependency->dependencyW3app->statusLabel() }}</span>
                                            @else
                                                —
                                            @endif
                                        </td>
                                        <td>{{ $dependency->notes ?: '—' }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="text-muted">No dependencies recorded.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="w3d-card w3d-reviews">
                    <div class="w3d-sec-h w3d-reviews-h"><i class="fa-solid fa-user-group"></i><div><h6>Reviews</h6></div></div>
                    <div class="w3d-reviews-grid">
                        <div class="w3d-rev-internal">
                            <div class="w3d-kd-h"><i class="fa-solid fa-user-group"></i> Internal Review</div>
                            @if ($latestReview)
                                <p class="w3d-rev-note">{{ $latestReview->review_notes ?: 'Submission review for marketplace.' }}</p>
                                <div class="w3d-approved"><i class="fa-solid fa-circle-check"></i> {{ $latestReview->statusLabel() }}</div>
                            @else
                                <p class="w3d-rev-note text-muted mb-0">No internal review recorded.</p>
                            @endif
                        </div>
                        <div class="w3d-rev-cust">
                            <div class="w3d-kd-h"><i class="fa-regular fa-star"></i> Customer Reviews</div>
                            @if ($ratingTotal > 0)
                            <div class="w3d-rev-body">
                                <div class="w3d-rev-score">
                                    <i class="fa-regular fa-star w3d-rev-star"></i>
                                    <div><strong>{{ number_format($ratingAvg, 1) }}</strong> <small>/ 5</small><div class="w3d-rev-sub">Overall Rating</div></div>
                                </div>
                                <div class="w3d-bars">
                                    @foreach ([5, 4, 3, 2, 1] as $star)
                                    <div class="w3rating-bar"><span>{{ $star }}</span><i class="fa-solid fa-star w3r-s w3r-s{{ $star }}"></i><div class="progress"><div class="progress-bar" style="width:{{ $ratingBars[$star] ?? 0 }}%"></div></div><small>{{ $ratingBars[$star] ?? 0 }}%</small></div>
                                    @endforeach
                                </div>
                            </div>
                            @else
                            <p class="text-muted mb-0">No customer reviews yet.</p>
                            @endif
                        </div>
                        <div class="w3d-rev-total">
                            <i class="fa-solid fa-user-group"></i>
                            <strong>{{ number_format($ratingTotal) }}</strong>
                            <small>Total Reviews</small>
                        </div>
                    </div>
                </section>

                <section class="w3d-card w3d-dlstats">
                    <div class="w3d-sec-h"><i class="fa-solid fa-chart-column"></i><div><h6>Download Statistics</h6></div></div>
                    <div class="w3d-dl-grid">
                        <div class="w3d-dl-total">
                            <span class="w3d-kpi-ic w3d-kpi-ic--dl"><i class="fa-solid fa-download"></i></span>
                            <div><strong>{{ number_format($w3app->downloads_count) }}</strong><small>Total Downloads</small></div>
                        </div>
                        <div id="w3detail-downloads" data-series="{{ json_encode($downloadCounts) }}" data-categories="{{ json_encode($downloadMonths) }}"></div>
                        <div class="w3d-dl-trend">
                            <div class="w3d-kd-h">Download Trend</div>
                            <div class="w3d-trend-val"><i class="fa-solid fa-arrow-trend-{{ $downloadTrendPct >= 0 ? 'up' : 'down' }}"></i> {{ $downloadTrendPct > 0 ? '+' : '' }}{{ $downloadTrendPct }}%</div>
                            <small>vs. previous period</small>
                        </div>
                    </div>
                </section>

            </div>
    
        </div>
    
@endsection

