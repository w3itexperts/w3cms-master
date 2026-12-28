@extends('appmanager::admin.layout.w3apps')

@section('w3apps_main')

        <div class="container-fluid w3apps-page w3modules-page" data-w3apps-page="modules-list" data-w3apps-title="{{ $breadcrumb_active ?? $page_title }}" data-page="modules-list">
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
                        <li class="breadcrumb-item active"><a href="javascript:void(0)">{{ $page_title }}</a></li>
                    </ol>
                </div>
            </div>

            @include('appmanager::admin.w3apps.partials.catalog_table', ['hideTypeFilter' => true])
        </div>

@endsection

