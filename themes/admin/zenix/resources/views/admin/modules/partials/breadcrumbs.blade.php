@php
	$current = $current ?? '';
@endphp
<ol class="breadcrumb">
	<li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">{{ __('common.dashboard') }}</a></li>
	<li class="breadcrumb-item"><a href="{{ route('modules.admin.index') }}">{{ __('Modules') }}</a></li>
	<li class="breadcrumb-item active"><a href="javascript:void(0)">{{ $current }}</a></li>
</ol>
