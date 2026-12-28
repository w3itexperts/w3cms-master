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
				<li class="breadcrumb-item"><a href="{{ route('admin.notification.index') }}">{{ __('common.notifications') }}</a></li>
				<li class="breadcrumb-item active"><a href="javascript:void(0)">{{ __('common.notifications_settings') }}</a></li>
			</ol>
		</div>
	</div>
	{{-- One form per group: saving one group never changes another one --}}
	@forelse($groups as $source => $group)
		@php
			$isOpen = request('open') ? request('open') === $source : $loop->first;
		@endphp
		<div class="card accordion accordion-rounded-stylish accordion-bordered">
			<div class="accordion-header rounded-lg card-header justify-content-start {{ $isOpen ? '' : 'collapsed' }}" data-bs-toggle="collapse" data-bs-target="#NotificationSettings{{ $loop->index }}" role="button">
				<span class="accordion-header-icon"></span>
				<h4 class="accordion-header-text m-0">{{ $group['title'] }} <span class="badge badge-primary ms-2">{{ $group['events']->count() }}</span></h4>
				<span class="accordion-header-indicator"></span>
			</div>
			<div class="collapse accordion__body {{ $isOpen ? 'show' : '' }}" id="NotificationSettings{{ $loop->index }}">
				<form action="{{ route('admin.notification.settings') }}" method="post">
					@csrf
					<input type="hidden" name="group" value="{{ $source }}">
					<div class="card-body">
						<div class="table-responsive">
							<table class="table table-responsive-sm mb-0">
								<thead>
									<tr>
										<th width="30"> <strong>  </strong> </th>
										<th> <strong> {{ __('common.event_type') }} </strong> </th>
										<th class="text-center"> <strong> {{ __('common.email') }} </strong> </th>
										<th class="text-center"> <strong> {{ __('common.web') }} </strong> </th>
										<th class="text-center"> <strong> {{ __('common.sms') }} </strong> </th>
									</tr>
								</thead>
								<tbody>
									@foreach($group['events'] as $event)
										<tr>
											@if($event->is_private)
												<td><i class="icon-lock" title="{{ __('common.notification_otp_locked') }}"></i></td>
												<td>{{ $event->title }}</td>
												<td colspan="3" class="text-center"><small>{{ __('common.notification_otp_locked') }}</small></td>
											@else
												<td>
													<label class="checkbox-inline">
														<input type="checkbox" name="notification_types[{{ $event->id }}][all]" class="form-check-input All-Notification" aria-label="{{ $event->title }}" @checked($event->status == 1)>
													</label>
												</td>
												<td>{{ $event->title }}</td>
												@foreach([1 => 'email', 2 => 'web', 3 => 'sms'] as $type => $channel)
													<td class="text-center">
														<label class="checkbox-inline">
															<input type="checkbox" name="notification_types[{{ $event->id }}][{{ $type }}]" class="form-check-input Notification" aria-label="{{ $event->title }}: {{ __('common.'.$channel) }}" @checked(Str::contains($event->notification_types, $type)) @disabled($event->status != 1)>
														</label>
													</td>
												@endforeach
											@endif
										</tr>
									@endforeach
								</tbody>
							</table>
						</div>
					</div>
					<div class="card-footer text-right">
						<input type="hidden" name="complete" value="1">
						<button type="submit" class="btn btn-primary">{{ __('common.update') }}</button>
					</div>
				</form>
			</div>
		</div>
	@empty
		<div class="card">
			<div class="card-body text-center">{{ __('common.no_notifications_setting_found') }}</div>
		</div>
	@endforelse

</div>

@endsection