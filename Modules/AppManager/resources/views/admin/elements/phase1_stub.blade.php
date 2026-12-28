<div class="container-fluid">
    <div class="row page-titles mx-0 mb-3">
        <div class="col-sm-6 p-0">
            <div class="welcome-text">
                <h4>{{ $page_title ?? __('appmanager::appmanager.app_manager') }}</h4>
                <p class="mb-0">{{ __('appmanager::appmanager.phase1_stub_intro') }}</p>
            </div>
        </div>
        <div class="col-sm-6 p-0 justify-content-sm-end mt-2 mt-sm-0 d-flex">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('admin.appmanager.dashboard.index') }}">{{ __('appmanager::appmanager.app_manager') }}</a></li>
                <li class="breadcrumb-item active"><a href="javascript:void(0)">{{ $page_title ?? '' }}</a></li>
            </ol>
        </div>
    </div>

    <div class="row">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">{{ $page_title ?? '' }}</h4>
                </div>
                <div class="card-body">
                    <p class="mb-2">{{ __('appmanager::appmanager.phase1_stub_intro') }}</p>
                    @if (! empty($screen_key))
                        <p class="text-muted small mb-0">
                            {{ __('appmanager::appmanager.screen') }}: <code>{{ $screen_key }}</code>
                        </p>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>