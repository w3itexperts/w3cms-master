@extends('admin.layout.default')

@push('inline-css')
    <link href="{{ theme_asset('vendor/tempus-dominus/tempus-dominus.min.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ theme_asset('vendor/tagify/tagify.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ theme_asset('vendor/lightgallery/css/lightgallery.min.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ theme_asset('vendor/daterangepicker/daterangepicker.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ theme_asset('vendor/toastr/css/toastr.min.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ theme_asset('vendor/dropzone/dropzone.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('modules/appmanager/css/w3apps.css') }}?v=20261128tree" rel="stylesheet" type="text/css" />
@endpush

@section('content')
    @yield('w3apps_main')
@endsection

@push('inline-scripts')
    <script src="{{ theme_asset('vendor/moment/moment.min.js') }}" type="text/javascript"></script>
    <script src="{{ theme_asset('vendor/popper/popper.min.js') }}" type="text/javascript"></script>
    <script src="{{ theme_asset('vendor/tempus-dominus/tempus-dominus.min.js') }}" type="text/javascript"></script>
    <script src="{{ theme_asset('vendor/daterangepicker/daterangepicker.js') }}" type="text/javascript"></script>
    <script src="{{ theme_asset('vendor/apexchart/apexchart.js') }}" type="text/javascript"></script>
    <script src="{{ theme_asset('vendor/tagify/tagify.js') }}" type="text/javascript"></script>
    <script src="{{ theme_asset('vendor/dropzone/dropzone-min.js') }}" type="text/javascript"></script>
    <script src="{{ theme_asset('vendor/toastr/js/toastr.min.js') }}" type="text/javascript"></script>
    <script src="{{ theme_asset('vendor/ckeditor/ckeditor.js') }}" type="text/javascript"></script>
    <script src="{{ asset('modules/appmanager/js/appmanager-custom.js') }}?v=20261202assets" type="text/javascript"></script>
@endpush