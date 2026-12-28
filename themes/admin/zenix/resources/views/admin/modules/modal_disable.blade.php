@php
	$dName       = $module->getName();
	$dDependents = array_values(array_filter((array) ($dependencyErrors ?? [])));
	$dBlocked    = count($dDependents) > 0;
@endphp
<div class="modal-header">
	<div class="mod-kicker">
		<span class="mod-kicker-icon"><i class="icon-power"></i></span>
		<div>
			<h5>{{ __('Deactivate') }} {{ $dName }}?</h5>
		</div>
	</div>
	<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<div class="modal-body">
	@include('admin.modules.module_summary', ['statusLabel' => __('Currently Active'), 'showType' => false])
	<div class="mod-section is-band">
		<h6><i class="icon-info"></i>{{ __('Impact') }}</h6>
		<div class="mod-check"><i class="icon-circle-check"></i><div>{{ __('Files will remain in the Modules directory') }}</div></div>
		<div class="mod-check"><i class="icon-circle-check"></i><div>{{ __('Database data will remain unchanged') }}</div></div>
		<div class="mod-check"><i class="icon-circle-check"></i><div>{{ __('Dependent features may stop working') }}</div></div>
	</div>
	@if($dBlocked)
		<div class="mod-note info">
			<i class="icon-triangle-alert"></i>
			<div>
				<p><strong>{{ $dName }} {{ __('cannot be deactivated') }}</strong></p>
				@foreach($dDependents as $dependencyError)
					<p>{{ $dependencyError }}</p>
				@endforeach
			</div>
		</div>
	@endif
	@foreach(($dependencyWarnings ?? []) as $dependencyWarning)
		<div class="mod-note warn">{{ $dependencyWarning }}</div>
	@endforeach
</div>
<div class="modal-footer">
	<button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
	@if($dBlocked)
		<button type="button" class="btn btn-primary" disabled><i class="icon-power"></i> {{ __('Deactivate') }}</button>
	@else
		<a href="{{ route('modules.admin.disable', ['module' => $dName]) }}" class="btn btn-primary" data-action-run><i class="icon-power"></i> {{ __('Deactivate') }}</a>
	@endif
</div>
