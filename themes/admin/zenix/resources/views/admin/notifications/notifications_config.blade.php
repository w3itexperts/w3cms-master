{{-- Extends layout --}}
@extends('admin.layout.default')

{{-- Content --}}
@section('content')

<div class="container-fluid">
	<div class="row page-titles mx-0 mb-3">
		<div class="col-sm-6 p-md-0">
			<div class="welcome-text">
				<h4>{{ __('common.welcome_back_title') }}</h4>
				<p class="mb-0">{{ __('common.welcome_back_desc') }}</p>
		    </div>
		</div>
		<div class="col-sm-6 p-md-0 justify-content-sm-end mt-2 mt-sm-0 d-flex">
			<ol class="breadcrumb">
				<li class="breadcrumb-item"><a href="{{ route('admin.notification.index') }}">{{ __('common.notifications_config') }}</a></li>
				<li class="breadcrumb-item active"><a href="javascript:void(0)">{{ __('common.all_notifications_config') }}</a></li>
			</ol>
		</div>
	</div>

	@php
        $collapsed = 'collapsed';
        $show = '';
    @endphp

    @if($filtered)
        @php
            $collapsed = '';
            $show = 'show';
        @endphp
    @endif

	<!-- row -->
	<!-- Row starts -->
	<div class="row">
		<!-- Column starts -->
		<div class="col-xl-12">
			<div class="card accordion accordion-rounded-stylish accordion-bordered" id="search-sec-outer">
				<div class="accordion-header rounded-lg card-header justify-content-start {{ $collapsed }}" data-bs-toggle="collapse" data-bs-target="#rounded-search-sec">
					<span class="accordion-header-icon"></span>
                    <h4 class="accordion-header-text m-0">{{ __('Search Notification Config') }}</h4>
                    <span class="accordion-header-indicator"></span>
				</div>
				<div class="card-body collapse accordion__body {{ $show }}" id="rounded-search-sec" data-bs-parent="#search-sec-outer">
					<form action="{{ route('admin.notification.notifications_config') }}" method="get">
						<input type="hidden" name="todo" value="Filter">
						<div class="row">
							<div class="mb-3 col-md-3">
								<input type="text" name="title" value="{{ request('title') }}" class="form-control" placeholder="{{ __('common.event_title') }}">
							</div>
							<div class="mb-3 col-md-3">
								<input type="text" name="code" value="{{ request('code') }}" class="form-control" placeholder="{{ __('common.code') }}">
							</div>
							<div class="mb-3 col-md-6">
								<input type="submit" name="search" value="{{ __('common.search') }}" class="btn btn-primary me-2"> 
								<a href="{{ route('admin.notification.notifications_config') }}" class="btn btn-danger">{{ __('common.reset') }}</a>
							</div>
						</div>
					</form>
				</div>
			</div>
		</div>
	</div>

	<div class="d-flex justify-content-between align-items-center mb-3">
		<h4 class="card-title mb-0">{{ __('common.all_notifications_config') }}</h4>
		<a href="{{ route('admin.notification.create') }}" class="btn btn-primary">{{ __('common.add_notification_config') }}</a>
	</div>

	{{-- System first, then one accordion per module --}}
	@forelse($groups as $source => $group)
		@php
			$isOpen = $filtered || $loop->first;
		@endphp
		<div class="card accordion accordion-rounded-stylish accordion-bordered">
			<div class="accordion-header rounded-lg card-header justify-content-start {{ $isOpen ? '' : 'collapsed' }}" data-bs-toggle="collapse" data-bs-target="#NotificationGroup{{ $loop->index }}" role="button">
				<span class="accordion-header-icon"></span>
				<h4 class="accordion-header-text m-0">{{ $group['title'] }} <span class="badge badge-primary ms-2">{{ $group['events']->count() }}</span></h4>
				<span class="accordion-header-indicator"></span>
			</div>
			<div class="card-body collapse accordion__body {{ $isOpen ? 'show' : '' }}" id="NotificationGroup{{ $loop->index }}">
				<div class="table-responsive">
					<table class="table table-responsive-md mb-0">
						<thead>
							<tr>
								<th style="width:20px;"><strong>{{ __('common.s_no') }}</strong></th>
								<th><strong>{{ __('common.event_title') }}</strong></th>
								<th><strong>{{ __('common.code') }}</strong></th>
								<th><strong>{{ __('common.email') }}</strong></th>
								<th><strong>{{ __('common.web') }}</strong></th>
								<th><strong>{{ __('common.sms') }}</strong></th>
								<th><strong>{{ __('common.actions') }}</strong></th>
							</tr>
						</thead>
						<tbody>
							@foreach($group['events'] as $event)
								<tr>
									<td>{{ $loop->iteration }}</td>
									<td>{{ $event->title }}</td>
									<td>{{ $event->code }}</td>
									@foreach([1 => ['edit_email_template', 'Email-Template'], 2 => ['edit_web_template', 'Web-Template'], 3 => ['edit_sms_template', 'SMS-Template']] as $type => $channel)
										<td>
											@if(Str::contains($event->notification_types, $type))
												<span class="btn btn-success shadow btn-xs sharp"><i class="icon-check"></i></span>
											@else
												<span class="btn btn-danger shadow btn-xs sharp"><i class="icon-x"></i></span>
											@endif
											<a href="{{ route('admin.notification.'.$channel[0], $event->id) }}" class="btn btn-primary shadow btn-xs sharp mr-1 {{ $channel[1] }}" title="{{ __('common.'.$channel[0]) }}"><i class="icon-pencil"></i></a>
										</td>
									@endforeach
									<td>
										<a href="{{ route('admin.notification.edit_template', $event->id) }}" class="btn btn-primary shadow btn-xs sharp mr-1 All-Template" title="{{ __('common.edit_notification_template') }}"><i class="icon-file-text"></i></a>
										<a href="{{ route('admin.notification.edit', $event->id) }}" class="btn btn-primary shadow btn-xs sharp mr-1" title="{{ __('common.edit_notification_config') }}"><i class="icon-pencil"></i></a>
										@if($event->is_private)
											<span class="btn btn-light shadow btn-xs sharp" title="{{ __('common.notification_otp_locked') }}"><i class="icon-lock"></i></span>
										@else
											<a href="{{ route('admin.notification.destroy', $event->id) }}" class="btn btn-danger shadow btn-xs sharp deleteRecord" data-alert_text="{{ __('common.notification_delete_alert') }}"><i class="icon-trash-2"></i></a>
										@endif
									</td>
								</tr>
							@endforeach
						</tbody>
					</table>
				</div>
			</div>
		</div>
	@empty
		<div class="card">
			<div class="card-body text-center">{{ __('common.no_notification_templates_found') }}</div>
		</div>
	@endforelse

</div>

@endsection