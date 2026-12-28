@php
	$identityUrl = trim((string) ($logo ?? ''));
	$identityOk = \App\Support\ModuleKind::isIconUrl($identityUrl);
	$identityClass = trim((string) ($class ?? 'im-module-icon'));
	$identityAlt = (string) ($alt ?? '');
@endphp
@if($identityOk)
	<span class="{{ $identityClass }}">
		<img src="{{ $identityUrl }}" alt="{{ $identityAlt }}" onerror="this.parentElement.remove()">
	</span>
@endif
