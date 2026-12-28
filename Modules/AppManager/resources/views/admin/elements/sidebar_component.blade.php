<li class="nav-label">{{ __('appmanager::appmanager.app_manager') }}</li>
<li>
    <a href="{{ route('admin.appmanager.dashboard.index') }}" class="ai-icon{{ request()->routeIs('admin.appmanager.dashboard.*') ? ' mm-active' : '' }}">
        <i class="icon-layout-dashboard"></i>
        <span class="nav-text">{{ __('appmanager::appmanager.dashboard') }}</span>
    </a>
</li>
<li>
    <a href="{{ route('admin.appmanager.w3apps.index') }}" class="ai-icon{{ request()->routeIs('admin.appmanager.w3apps.index', 'admin.appmanager.w3apps.view', 'admin.appmanager.w3apps.edit', 'admin.appmanager.w3apps.create') ? ' mm-active' : '' }}">
        <i class="icon-box"></i>
        <span class="nav-text">{{ __('appmanager::appmanager.all_w3apps') }}</span>
    </a>
</li>
<li>
    <a href="{{ route('admin.appmanager.themes.index') }}" class="ai-icon{{ request()->routeIs('admin.appmanager.themes.*') ? ' mm-active' : '' }}">
        <i class="icon-palette"></i>
        <span class="nav-text">{{ __('appmanager::appmanager.all_themes') }}</span>
    </a>
</li>
<li>
    <a href="{{ route('admin.appmanager.modules.index') }}" class="ai-icon{{ request()->routeIs('admin.appmanager.modules.*') ? ' mm-active' : '' }}">
        <i class="icon-puzzle"></i>
        <span class="nav-text">{{ __('appmanager::appmanager.all_modules') }}</span>
    </a>
</li>
<li>
    <a href="{{ route('admin.appmanager.theme_presets.index') }}" class="ai-icon{{ request()->routeIs('admin.appmanager.theme_presets.*') ? ' mm-active' : '' }}">
        <i class="icon-swatch-book"></i>
        <span class="nav-text">{{ __('appmanager::appmanager.theme_presets') }}</span>
    </a>
</li>
<li>
    <a href="{{ route('admin.appmanager.versions.index') }}" class="ai-icon{{ request()->routeIs('admin.appmanager.versions.*') ? ' mm-active' : '' }}">
        <i class="icon-git-branch"></i>
        <span class="nav-text">{{ __('appmanager::appmanager.versions_management') }}</span>
    </a>
</li>
<li>
    <a href="{{ route('admin.appmanager.assets.index') }}" class="ai-icon{{ request()->routeIs('admin.appmanager.assets.*') ? ' mm-active' : '' }}">
        <i class="icon-folder-open"></i>
        <span class="nav-text">{{ __('appmanager::appmanager.assets_library') }}</span>
    </a>
</li>
<li>
    <a href="{{ route('admin.appmanager.categories.index') }}" class="ai-icon{{ request()->routeIs('admin.appmanager.categories.*') ? ' mm-active' : '' }}">
        <i class="icon-tags"></i>
        <span class="nav-text">{{ __('appmanager::appmanager.categories') }}</span>
    </a>
</li>
<li>
    <a class="has-arrow ai-icon" href="javascript:void(0)" aria-expanded="false">
        <i class="icon-user-round"></i>
        <span class="nav-text">{{ __('appmanager::appmanager.authors') }}</span>
    </a>
    <ul aria-expanded="false">
        <li><a href="{{ route('admin.appmanager.authors.index') }}" class="{{ request()->routeIs('admin.appmanager.authors.index', 'admin.appmanager.authors.store', 'admin.appmanager.authors.update', 'admin.appmanager.authors.destroy') ? 'mm-active' : '' }}">{{ __('appmanager::appmanager.all_authors') }}</a></li>
        <li><a href="{{ route('admin.appmanager.authors.verification') }}" class="{{ request()->routeIs('admin.appmanager.authors.verification', 'admin.appmanager.authors.update_verification') ? 'mm-active' : '' }}">{{ __('appmanager::appmanager.author_verification') }}</a></li>
    </ul>
</li>
<li>
    <a class="has-arrow ai-icon" href="javascript:void(0)" aria-expanded="false">
        <i class="icon-inbox"></i>
        <span class="nav-text">{{ __('appmanager::appmanager.submissions') }}</span>
    </a>
    <ul aria-expanded="false">
        <li><a href="{{ route('admin.appmanager.submissions.dashboard') }}" class="{{ request()->routeIs('admin.appmanager.submissions.dashboard') ? 'mm-active' : '' }}">{{ __('appmanager::appmanager.submissions_review') }}</a></li>
        <li><a href="{{ route('admin.appmanager.submissions.pending') }}" class="{{ request()->routeIs('admin.appmanager.submissions.pending') ? 'mm-active' : '' }}">{{ __('appmanager::appmanager.pending_submissions') }}</a></li>
        <li><a href="{{ route('admin.appmanager.submissions.history') }}" class="{{ request()->routeIs('admin.appmanager.submissions.history') ? 'mm-active' : '' }}">{{ __('appmanager::appmanager.submission_history') }}</a></li>
    </ul>
</li>
<li>
    <a href="{{ route('admin.appmanager.reviews.index') }}" class="ai-icon{{ request()->routeIs('admin.appmanager.reviews.*') ? ' mm-active' : '' }}">
        <i class="icon-message-circle"></i>
        <span class="nav-text">{{ __('appmanager::appmanager.ratings_reviews') }}</span>
    </a>
</li>
<li>
    <a class="has-arrow ai-icon" href="javascript:void(0)" aria-expanded="false">
        <i class="icon-download"></i>
        <span class="nav-text">{{ __('appmanager::appmanager.downloads') }}</span>
    </a>
    <ul aria-expanded="false">
        <li><a href="{{ route('admin.appmanager.downloads.analytics') }}" class="{{ request()->routeIs('admin.appmanager.downloads.analytics') ? 'mm-active' : '' }}">{{ __('appmanager::appmanager.dashboard') }}</a></li>
        <li><a href="{{ route('admin.appmanager.downloads.history') }}" class="{{ request()->routeIs('admin.appmanager.downloads.history') ? 'mm-active' : '' }}">{{ __('appmanager::appmanager.download_history') }}</a></li>
        <li><a href="{{ route('admin.appmanager.downloads.installations') }}" class="{{ request()->routeIs('admin.appmanager.downloads.installations') ? 'mm-active' : '' }}">{{ __('appmanager::appmanager.installations') }}</a></li>
    </ul>
</li>