@extends('appmanager::admin.layout.w3apps')

@section('w3apps_main')

        <div class="container-fluid w3apps-page w3au-page" data-w3apps-page="authors" data-w3apps-title="{{ $page_title }}">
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


            <div class="row g-3 mb-3 align-items-stretch" id="w3auStats">
                @include('appmanager::admin.authors.partials.stats')
            </div>

            <div class="row">
                <div class="col-xl-12">
                    <div class="card accordion accordion-rounded-stylish accordion-bordered" id="w3au-search-outer">
                        <div class="accordion-header card-header justify-content-start rounded-lg" data-bs-toggle="collapse" data-bs-target="#w3au-search-sec" aria-expanded="true">
                            <span class="accordion-header-icon"></span>
                            <h4 class="accordion-header-text m-0">Search Authors</h4>
                            <span class="accordion-header-indicator"></span>
                        </div>
                        <div class="card-body collapse show accordion__body" id="w3au-search-sec" data-bs-parent="#w3au-search-outer">
                            <form id="w3auFilterForm" action="{{ route('admin.appmanager.authors.index') }}" method="get">
                                <div class="w3au-filter">
                                    <div class="w3au-search">
                                        <input type="search" name="q" id="w3auSearch" class="form-control" placeholder="Search authors by name, email or company…" aria-label="Search authors" value="{{ request('q') }}">
                                        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                                    </div>
                                    <select name="status" class="default-select form-control w3au-select" aria-label="Status">
                                        <option value="">All Status</option>
                                        <option value="active" @selected(request('status') === 'active')>Active</option>
                                        <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
                                    </select>
                                    <select name="author_type" class="default-select form-control w3au-select" aria-label="Author type">
                                        <option value="">All Types</option>
                                        <option value="individual" @selected(request('author_type') === 'individual')>Individual</option>
                                        <option value="company" @selected(request('author_type') === 'company')>Company</option>
                                        <option value="w3cms" @selected(request('author_type') === 'w3cms')>W3CMS</option>
                                    </select>
                                    <div class="w3au-sort">
                                        <span class="w3au-sort-label">Sort By</span>
                                        <select name="sort" id="w3auSort" class="default-select form-control w3au-select" aria-label="Sort by">
                                            <option value="newest" @selected(request('sort', 'newest') === 'newest')>Newest First</option>
                                            <option value="oldest" @selected(request('sort') === 'oldest')>Oldest First</option>
                                            <option value="name" @selected(request('sort') === 'name')>Name A–Z</option>
                                            <option value="apps" @selected(request('sort') === 'apps')>Most W3Apps</option>
                                        </select>
                                    </div>
                                    <div class="w3au-filter-actions">
                                        <button type="button" class="btn btn-danger" id="w3auReset">Reset</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-xl-12" id="w3auListing">
                    @include('appmanager::admin.authors.partials.listing')
                </div>
            </div>

    <div class="offcanvas offcanvas-end w3apps-offcanvas w3av-drawer" tabindex="-1" id="w3auViewDrawer" aria-labelledby="w3auViewTitle">
        <div class="offcanvas-body">
            <div class="w3av-drawer-top">
                <div class="w3av-drawer-hero">
                    <span class="w3av-drawer-avatar" id="w3auViewAvatar" aria-hidden="true">W3</span>
                    <div>
                        <h5 class="w3av-drawer-title" id="w3auViewTitle">Author</h5>
                        <p class="w3av-drawer-sub mb-0" id="w3auViewEmail"></p>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
            </div>
            <div class="w3av-drawer-body">
                <dl class="w3av-meta">
                    <div><dt>Company / Organization</dt><dd id="w3auViewCompany"></dd></div>
                    <div><dt>Author Type</dt><dd id="w3auViewType"></dd></div>
                    <div><dt>W3Apps</dt><dd id="w3auViewApps"></dd></div>
                    <div><dt>Downloads</dt><dd id="w3auViewDownloads"></dd></div>
                    <div><dt>Rating</dt><dd id="w3auViewRating"></dd></div>
                    <div><dt>Account Status</dt><dd id="w3auViewStatus"></dd></div>
                    <div><dt>Joined On</dt><dd id="w3auViewJoined"></dd></div>
                    <div><dt>Website</dt><dd id="w3auViewWebsite"></dd></div>
                    <div><dt>Bio</dt><dd id="w3auViewBio"></dd></div>
                </dl>
            </div>
            <div class="w3drawer-foot">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="offcanvas">Close</button>
                <button type="button" class="btn btn-primary" id="w3auViewEdit">Edit Author</button>
            </div>
        </div>
    </div>
    <div class="offcanvas offcanvas-end w3apps-offcanvas w3av-drawer" tabindex="-1" id="w3auEditDrawer" aria-labelledby="w3auEditTitle">
        <div class="offcanvas-body">
            <div class="w3av-drawer-top">
                <div class="w3av-drawer-hero">
                    <span class="w3av-drawer-ico" aria-hidden="true"><i class="fa-solid fa-user-plus"></i></span>
                    <div>
                        <h5 class="w3av-drawer-title" id="w3auEditTitle">Add Author</h5>
                        <p class="w3av-drawer-sub mb-0" id="w3auEditSub">Create a new author profile and manage account details.</p>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
            </div>
            <form class="w3av-drawer-form" id="w3auEditForm" method="post" action="{{ route('admin.appmanager.authors.store') }}" enctype="multipart/form-data" data-store-action="{{ route('admin.appmanager.authors.store') }}" data-update-action="{{ route('admin.appmanager.authors.update', ['id' => '__ID__']) }}">
                @csrf
                <h6 class="w3av-section">User Account</h6>
                <div class="mb-3">
                    <label class="form-label" for="w3auName">Full Name <span class="text-danger">*</span></label>
                    <input class="form-control" type="text" id="w3auName" name="name" placeholder="Enter author name" value="{{ old('name') }}" autocomplete="name">
                    <div class="invalid-feedback d-block w3au-field-error" data-field="name"></div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="w3auEmail">Email <span class="text-danger">*</span></label>
                    <input class="form-control" type="email" id="w3auEmail" name="email" placeholder="Enter email address" value="{{ old('email') }}" autocomplete="off">
                    <div class="invalid-feedback d-block w3au-field-error" data-field="email"></div>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-sm-6">
                        <label class="form-label" for="w3auPassword">Password <span class="text-danger w3au-password-required">*</span></label>
                        <div class="input-group">
                            <input class="form-control" type="password" id="w3auPassword" name="password" autocomplete="new-password" value="{{ old('password') }}">
                            <span class="input-group-text w3au-show-pass" role="button" tabindex="0" aria-label="Show password">
                                <i class="icon-eye-off"></i>
                                <i class="icon-eye"></i>
                            </span>
                        </div>
                        <p class="w3av-hint mb-0 d-none" id="w3auPasswordHint">Leave blank to keep the current password.</p>
                        <div class="invalid-feedback d-block w3au-field-error" data-field="password"></div>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label" for="w3auPasswordConfirm">Confirm Password <span class="text-danger w3au-password-required">*</span></label>
                        <div class="input-group">
                            <input class="form-control" type="password" id="w3auPasswordConfirm" name="password_confirmation" autocomplete="new-password" value="{{ old('password_confirmation') }}">
                            <span class="input-group-text w3au-show-pass" role="button" tabindex="0" aria-label="Show confirm password">
                                <i class="icon-eye-off"></i>
                                <i class="icon-eye"></i>
                            </span>
                        </div>
                        <div class="invalid-feedback d-block w3au-field-error" data-field="password_confirmation"></div>
                    </div>
                </div>
                <h6 class="w3av-section">Author Details</h6>
                <div class="mb-3">
                    <label class="form-label" for="w3auWebsite">Website</label>
                    <input class="form-control" type="text" id="w3auWebsite" name="website" placeholder="https://…" value="{{ old('website') }}">
                    <div class="invalid-feedback d-block w3au-field-error" data-field="website"></div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="w3auCompany">Company / Organization</label>
                    <input class="form-control" type="text" id="w3auCompany" name="company" placeholder="Enter company or organization name" value="{{ old('company') }}">
                    <div class="invalid-feedback d-block w3au-field-error" data-field="company"></div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Author Avatar</label>
                    <div class="w3av-avatar-row">
                        <label class="w3av-drop" for="w3auAvatar">
                            <i class="fa-solid fa-cloud-arrow-up"></i>
                            <span>Drag &amp; drop image here or</span>
                            <span class="w3av-choose">Choose File</span>
                            <input type="file" id="w3auAvatar" name="avatar_file" accept="image/png,image/jpeg,image/webp">
                        </label>
                        <span class="w3av-avatar-preview" id="w3auAvatarPreview" aria-hidden="true"><i class="fa-solid fa-user"></i></span>
                    </div>
                    <p class="w3av-hint mb-0">Recommended size: 200 × 200 px (JPG, PNG, WebP)</p>
                    <div class="invalid-feedback d-block w3au-field-error" data-field="avatar_file"></div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="w3auBio">Short Bio</label>
                    <textarea class="form-control" id="w3auBio" name="bio" rows="4" maxlength="500" placeholder="Enter author bio (optional)">{{ old('bio') }}</textarea>
                    <div class="text-end"><span class="w3av-count" id="w3auBioCount">0 / 500</span></div>
                    <div class="invalid-feedback d-block w3au-field-error" data-field="bio"></div>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <label class="form-label" for="w3auType">Author Type <span class="text-danger">*</span></label>
                        <select class="default-select form-control w3av-drawer-select" id="w3auType" name="author_type">
                            <option value="individual" @selected(old('author_type', 'individual') === 'individual')>Individual</option>
                            <option value="company" @selected(old('author_type') === 'company')>Company</option>
                            <option value="w3cms" @selected(old('author_type') === 'w3cms')>W3CMS</option>
                        </select>
                        <div class="invalid-feedback d-block w3au-field-error" data-field="author_type"></div>
                    </div>
                    <div class="col-6">
                        <label class="form-label" for="w3auVerification">Verification Status <span class="text-danger">*</span></label>
                        <select class="default-select form-control w3av-drawer-select" id="w3auVerification" name="verification_status">
                            <option value="pending" @selected(old('verification_status', 'pending') === 'pending')>Pending</option>
                            <option value="verified" @selected(old('verification_status') === 'verified')>Verified</option>
                            <option value="rejected" @selected(old('verification_status') === 'rejected')>Rejected</option>
                        </select>
                        <div class="invalid-feedback d-block w3au-field-error" data-field="verification_status"></div>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="w3auAccount">Author Status <span class="text-danger">*</span></label>
                    <select class="default-select form-control w3av-drawer-select" id="w3auAccount" name="status">
                        <option value="active" @selected(old('status', 'active') === 'active')>Active</option>
                        <option value="inactive" @selected(old('status') === 'inactive')>Inactive</option>
                    </select>
                    <div class="invalid-feedback d-block w3au-field-error" data-field="status"></div>
                </div>
                <div class="w3drawer-foot">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="offcanvas">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="w3auSave">Save Author</button>
                </div>
            </form>
        </div>
    </div>
        </div>

@endsection

