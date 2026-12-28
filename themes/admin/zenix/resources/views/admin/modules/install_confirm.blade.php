<div class="installed-modules-page add-modules-page">
	@if(empty($module))
		<div class="modal-header">
			<div class="mod-kicker">
				<span class="mod-kicker-icon"><i class="icon-download"></i></span>
				<div>
					<h5 id="modInstallTitle">{{ __('Install module?') }}</h5>
					<p>{{ __('You are about to download and install this module from W3CMS.in.') }}</p>
				</div>
			</div>
			<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
		</div>
		<div class="modal-body" id="modInstallBody">
			<div class="mod-note danger">{{ $api_error ?: __('Unable to fetch module details.') }}</div>
		</div>
		<div class="modal-footer">
			<button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Close') }}</button>
		</div>
	@else
		@php
			$author = data_get($module, 'author.name');
			if (! is_string($author) || $author === '') {
				$authorRaw = $module['author'] ?? null;
				$author    = is_string($authorRaw) && $authorRaw !== '' ? $authorRaw : ($module['author_email'] ?? 'W3CMS');
			}
			$excerpt = trim((string) ($module['excerpt'] ?? ''));
			$descPlain = $excerpt !== ''
				? trim(preg_replace('/\s+/', ' ', strip_tags($excerpt)))
				: trim(preg_replace('/\s+/', ' ', strip_tags((string) ($module['description'] ?? ''))));
			$descPlain = $descPlain !== '' ? $descPlain : __('No description provided yet.');
			$logo   = is_string($module['logo'] ?? null) && \App\Support\ModuleKind::isIconUrl($module['logo']) ? $module['logo'] : null;
			$type   = trim((string) ($module['classification_label'] ?? ''));
			if ($type === '') {
				$type = ($module['type'] ?? 'P') === 'T' ? __('Theme') : (! empty($module['parent_slug']) ? __('Add-on') : (! empty($module['is_core']) ? __('Core') : __('Module')));
			}
		@endphp
		<div class="modal-header">
			<div class="mod-kicker">
				<span class="mod-kicker-icon"><i class="icon-download"></i></span>
				<div>
					<h5 id="modInstallTitle">{{ __('Install module?') }}</h5>
					<p>{{ __('You are about to download and install this module from W3CMS.in.') }}</p>
				</div>
			</div>
			<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
		</div>
		<div class="modal-body" id="modInstallBody">
			<div class="mod-summary">
				@include('admin.modules.partials.module_identity', ['logo' => $logo, 'alt' => $module['title']])
				<div>
					<h6>{{ $module['title'] }}</h6>
					<p>{{ \Illuminate\Support\Str::limit($descPlain, 140) }}</p>
					<div class="mod-pills">
						@if(!empty($module['version']))
							<span class="mod-pill">v{{ $module['version'] }}</span>
						@endif
						<span class="mod-pill">{{ __('By') }} {{ $author }}</span>
						@if(!empty($module['size']))
							<span class="mod-pill">{{ $module['size'] }}</span>
						@endif
						<span class="mod-pill is-primary">{{ $type }}</span>
					</div>
				</div>
			</div>
			@php
				$reqW3 = trim((string) ($module['minimum_w3cms_version'] ?? ''));
				$reqPhp = trim((string) ($module['minimum_php_version'] ?? ''));
				$curW3 = (string) config('constants.version');
				$curPhp = PHP_VERSION;
				$w3Ok = $reqW3 !== '' ? version_compare($curW3, $reqW3, '>=') : null;
				$phpOk = $reqPhp !== '' ? version_compare($curPhp, $reqPhp, '>=') : null;
			@endphp
			<div class="mod-section">
				<h6>{{ __('Requirements & Compatibility') }}</h6>
				<div class="mod-check"><i class="{{ $w3Ok === false ? 'icon-circle-x' : ($w3Ok === true ? 'icon-circle-check' : 'icon-info') }}"></i><div>{{ $reqW3 !== '' ? __('Requires W3CMS :v+', ['v' => $reqW3]) : __('W3CMS requirement is not specified') }}<small>{{ __('This site is :v', ['v' => $curW3]) }}</small></div></div>
				<div class="mod-check"><i class="{{ $phpOk === false ? 'icon-circle-x' : ($phpOk === true ? 'icon-circle-check' : 'icon-info') }}"></i><div>{{ $reqPhp !== '' ? __('Requires PHP :v+', ['v' => $reqPhp]) : __('PHP requirement is not specified') }}<small>{{ __('This server is :v', ['v' => $curPhp]) }}</small></div></div>
				<div class="mod-check"><i class="icon-info"></i><div>{{ __('Package files are validated during installation') }}<small>{{ __('ZIP structure and module.json are checked before extraction.') }}</small></div></div>
			</div>
			<div class="mod-note info">
				<div class="mod-note-head"><i class="icon-info"></i><strong>{{ __('Installation Information') }}</strong></div>
				<p>{{ __('The package will be downloaded from W3CMS.in and installed into your website\'s Modules directory. The module will be ready to use after installation is complete.') }}</p>
			</div>
			@if(!empty($module['installed']))
				<div class="mod-note warn">{{ __('This module is already installed on your system.') }}</div>
			@endif
			@foreach(($dependencyErrors ?? []) as $dependencyError)
				<div class="mod-note danger">{{ $dependencyError }}</div>
			@endforeach
			@foreach(($dependencyWarnings ?? []) as $dependencyWarning)
				<div class="mod-note warn">{{ $dependencyWarning }}</div>
			@endforeach
		</div>
		<div class="modal-footer">
			<button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
			@if(!empty($module['installed']))
				<a class="btn btn-primary disabled" href="{{ route('modules.admin.index') }}">{{ __('Installed') }}</a>
			@elseif(!empty($dependencyErrors))
				<button type="button" class="btn btn-primary" disabled><i class="icon-download"></i> {{ __('Install') }}</button>
			@else
				<button type="button" class="btn btn-primary" id="modInstallGo"
					data-package="{{ $module['package'] }}"
					data-slug="{{ $module['slug'] }}"
					data-name="{{ $module['title'] }}"
					data-desc="{{ \Illuminate\Support\Str::limit($descPlain, 140) }}"
					data-version="{{ $module['version'] ?? '' }}"
					data-author="{{ $author }}"
					data-size="{{ $module['size'] ?? '' }}"
					data-type="{{ $type }}"
					data-tone=""
					data-icon="{{ $logo }}"><i class="icon-download"></i> {{ __('Install') }}</button>
			@endif
		</div>
	@endif
</div>
