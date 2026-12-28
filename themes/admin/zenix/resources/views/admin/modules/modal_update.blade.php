@php
	$uVersion = $module->get('version') ?: '—';
	$info = $updateInfo ?? [];
	$uPublished = trim((string) ($info['published_version'] ?? ''));
	$updateAvailable = ! empty($info['update_available']);
	$canUpdate = ! empty($canUpdate);
	$store = is_array($storeModule ?? null) ? $storeModule : [];
	$title = trim((string) ($store['title'] ?? '')) ?: $module->getName();
	$logo = is_string($store['logo'] ?? null) && \App\Support\ModuleKind::isIconUrl($store['logo']) ? $store['logo'] : \App\Support\ModuleKind::iconUrl($module);
	$excerpt = trim((string) ($store['excerpt'] ?? ''));
	$descPlain = $excerpt !== ''
		? trim(preg_replace('/\s+/', ' ', strip_tags($excerpt)))
		: trim(preg_replace('/\s+/', ' ', strip_tags((string) ($module->getDescription() ?: ''))));
	$descPlain = $descPlain !== '' ? $descPlain : __('No description provided');
	$reqW3 = trim((string) (($store['minimum_w3cms_version'] ?? '') ?: $module->get('required_w3cms_version') ?: ''));
	$reqPhp = trim((string) (($store['minimum_php_version'] ?? '') ?: $module->get('requires_php') ?: ''));
	$curW3 = (string) config('constants.version');
	$curPhp = PHP_VERSION;
	$w3Ok = $reqW3 !== '' ? version_compare($curW3, $reqW3, '>=') : null;
	$phpOk = $reqPhp !== '' ? version_compare($curPhp, $reqPhp, '>=') : null;
	$author = trim((string) ($module->get('author') ?: ''));
	if ($author === '') {
		$authorRaw = data_get($store, 'author.name');
		$author = is_string($authorRaw) && $authorRaw !== '' ? $authorRaw : '';
	}
	if ($author === '') {
		$authorRaw = $store['author'] ?? null;
		$author = is_string($authorRaw) && $authorRaw !== '' ? $authorRaw : (string) ($store['author_email'] ?? '');
	}
	$slug = trim((string) $module->get('slug'));
	$typeLabel = trim((string) ($store['classification_label'] ?? ''));
	if ($typeLabel === '') {
		$kind = \App\Support\ModuleKind::kind($module, $protectedModules ?? []);
		if (! empty($store['is_core'])) {
			$kind = \App\Support\ModuleKind::CORE;
		} elseif (trim((string) ($store['parent_slug'] ?? '')) !== '') {
			$kind = \App\Support\ModuleKind::ADDON;
		}
		$typeLabel = \App\Support\ModuleKind::label($kind);
	}
	$sizeLabel = trim((string) ($store['size'] ?? ''));
	$docsLink = is_string($store['documentation_link'] ?? null) ? trim($store['documentation_link']) : '';
	if ($docsLink !== '' && (! filter_var($docsLink, FILTER_VALIDATE_URL) || ! preg_match('#^https?://#i', $docsLink))) {
		$docsLink = '';
	}

	$notesRaw = '';
	$releaseRaw = '';
	$versions = is_array($store['versions'] ?? null) ? $store['versions'] : [];
	foreach ($versions as $entry) {
		$entry = is_array($entry) ? $entry : (array) $entry;
		if (trim((string) ($entry['version'] ?? '')) !== $uPublished) {
			continue;
		}
		$notesRaw = (string) ($entry['release_notes'] ?? '');
		$releaseRaw = trim((string) ($entry['release_date'] ?? ''));
		if ($releaseRaw === '' && ! empty($entry['released_at'])) {
			$releaseRaw = (string) $entry['released_at'];
		}
		break;
	}
	if ($notesRaw === '') {
		$notesRaw = (string) ($store['release_notes'] ?? '');
	}
	if ($releaseRaw === '') {
		$releaseRaw = (string) ($store['launching_date'] ?? $store['updated_at'] ?? '');
	}
	$releaseLabel = '';
	if ($releaseRaw !== '') {
		try {
			$releaseLabel = \Illuminate\Support\Carbon::parse($releaseRaw)->format('M j, Y');
		} catch (\Throwable $e) {
			$releaseLabel = $releaseRaw;
		}
	}
	$notesHtml = str_ireplace(['</li>', '<br>', '<br/>', '<br />', '</p>', '</h4>', '</h5>'], "\n", $notesRaw);
	$noteLines = array_values(array_filter(array_map('trim', preg_split('/\R+/', html_entity_decode(strip_tags($notesHtml))))));
	$changelogBullets = array_slice($noteLines, 0, 5);

	$blockReason = '';
	if (!empty($dependencyErrors)) {
		$blockReason = implode(' ', (array) $dependencyErrors);
	} elseif ($slug === '') {
		$blockReason = __('This module has no marketplace slug, so it cannot be updated from W3CMS.in.');
	} elseif (! $canUpdate && ($info['state'] ?? '') === 'current') {
		$blockReason = __('This module is already on the published version.');
	} elseif (! $canUpdate) {
		$blockReason = __('This module cannot be updated from W3CMS.in.');
	}
@endphp
<div id="modUpdate">
	<div class="modal-header">
		<div class="mod-kicker">
			<span class="mod-kicker-icon"><i class="icon-download"></i></span>
			<div>
				<h5>{{ __('Update :name?', ['name' => $title]) }}</h5>
				<p>{{ __('You are about to update this module to a newer version from W3CMS.in.') }}</p>
			</div>
		</div>
		<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
	</div>
	<div class="modal-body">
		<div class="mod-summary">
			@include('admin.modules.partials.module_identity', ['logo' => $logo, 'alt' => $title])
			<div>
				<h6>{{ $title }}</h6>
				<p>{{ \Illuminate\Support\Str::limit($descPlain, 140) }}</p>
				<div class="mod-pills mod-byline">
					@if($author !== '')
						<span class="mod-pill">{{ __('By') }} {{ $author }}</span>
					@endif
					@if($sizeLabel !== '')
						<span class="mod-pill">{{ $sizeLabel }}</span>
					@endif
					<span class="mod-pill is-primary">{{ $typeLabel }}</span>
				</div>
			</div>
		</div>

		<div class="mod-versions">
			<div class="mod-version-box">
				<small>{{ __('Current Version') }}</small>
				<strong>{{ $uVersion }}</strong>
				<span>{{ __('Installed on your website') }}</span>
			</div>
			<i class="icon-arrow-right mod-version-arrow" aria-hidden="true"></i>
			<div class="mod-version-box{{ $updateAvailable ? ' is-new' : '' }}">
				<small>{{ __('New Version') }}</small>
				<div class="mod-version-head">
					<strong>{{ $uPublished !== '' ? $uPublished : '—' }}</strong>
					@if($updateAvailable)
						<span class="mod-update-badge">{{ __('Update') }}</span>
					@endif
				</div>
			</div>
		</div>

		<div class="mod-facts">
			<div class="mod-fact">
				<i class="icon-user" aria-hidden="true"></i>
				<div>
					<small>{{ __('Author') }}</small>
					<strong>{{ $author !== '' ? $author : '—' }}</strong>
				</div>
			</div>
			<div class="mod-fact">
				<i class="icon-calendar" aria-hidden="true"></i>
				<div>
					<small>{{ __('Release Date') }}</small>
					<strong>{{ $releaseLabel !== '' ? $releaseLabel : '—' }}</strong>
				</div>
			</div>
			<div class="mod-fact">
				<i class="icon-database" aria-hidden="true"></i>
				<div>
					<small>{{ __('Package Size') }}</small>
					<strong>{{ $sizeLabel !== '' ? $sizeLabel : '—' }}</strong>
				</div>
			</div>
		</div>

		@if($uPublished !== '')
			<div class="mod-section mod-wn">
				<h6>{{ __('What\'s New in v:version', ['version' => $uPublished]) }}</h6>
				@if(!empty($changelogBullets))
					<ul class="mod-bullets">
						@foreach($changelogBullets as $bullet)
							<li>{{ $bullet }}</li>
						@endforeach
					</ul>
				@else
					<p class="mb-2 text-secondary">{{ __('No release notes provided for this version.') }}</p>
				@endif
				@if($docsLink !== '')
					<a class="mod-changelog" href="{{ $docsLink }}" target="_blank" rel="noopener">{{ __('View Full Changelog') }} <i class="icon-external-link"></i></a>
				@endif
			</div>
		@endif

		<div class="mod-section mod-cx">
			<h6>{{ __('Compatibility & Dependencies') }}</h6>
			<div class="mod-compat">
				<i class="{{ $w3Ok === false ? 'icon-circle-x text-danger' : 'icon-circle-check' }}" aria-hidden="true"></i>
				<div>
					@if($w3Ok === false)
						<strong>{{ __('Not compatible with your current W3CMS version') }}</strong>
						<span>{{ __('This module requires W3CMS :v+. This site is :cur.', ['v' => $reqW3, 'cur' => $curW3]) }}</span>
					@else
						<strong>{{ __('Compatible with your current W3CMS version') }}</strong>
						<span>{{ $reqW3 !== ''
							? __('This module requires W3CMS :v+. This site is :cur.', ['v' => $reqW3, 'cur' => $curW3])
							: __('This module is compatible with your installed W3CMS version.') }}</span>
					@endif
				</div>
			</div>
			@if($reqPhp !== '')
				<div class="mod-compat">
					<i class="{{ $phpOk === false ? 'icon-circle-x text-danger' : 'icon-circle-check' }}" aria-hidden="true"></i>
					<div>
						@if($phpOk === false)
							<strong>{{ __('PHP requirement is not met') }}</strong>
							<span>{{ __('This module requires PHP :v+. This server is :cur.', ['v' => $reqPhp, 'cur' => $curPhp]) }}</span>
						@else
							<strong>{{ __('PHP requirement satisfied') }}</strong>
							<span>{{ __('This module requires PHP :v+. This server is :cur.', ['v' => $reqPhp, 'cur' => $curPhp]) }}</span>
						@endif
					</div>
				</div>
			@endif
			@foreach(($dependencyRows ?? []) as $dep)
				@php
					$dep = is_array($dep) ? $dep : (array) $dep;
					$depTitle = trim((string) ($dep['name'] ?? $dep['slug'] ?? ''));
					$depType = trim((string) ($dep['type'] ?? 'required'));
					$depNeed = trim((string) ($dep['need'] ?? ''));
					$depStatus = trim((string) ($dep['status'] ?? ''));
					$depVersion = trim((string) ($dep['installed_version'] ?? ''));
					$depOk = ! empty($dep['ok']);
					$depTypeLabel = match ($depType) {
						'optional' => __('Optional'),
						'conflict' => __('Conflict'),
						default => __('Required'),
					};
				@endphp
				@if($depTitle !== '')
					<div class="mod-compat">
						<i class="{{ $depOk ? 'icon-circle-check' : 'icon-circle-x text-danger' }}" aria-hidden="true"></i>
						<div>
							<strong>{{ $depTitle }} ({{ $dep['slug'] ?? '' }})</strong>
							<span>{{ $depTypeLabel }} {{ $depNeed }}. {{ $depVersion !== '' ? __('Installed :version (:status).', ['version' => $depVersion, 'status' => $depStatus]) : __('Not installed.') }}</span>
						</div>
					</div>
				@endif
			@endforeach
			@foreach(($dependencyWarnings ?? []) as $dependencyWarning)
				<div class="mod-compat">
					<i class="icon-info" aria-hidden="true"></i>
					<div><span>{{ $dependencyWarning }}</span></div>
				</div>
			@endforeach
		</div>

		@if($blockReason !== '')
			<div class="mod-note warn">{{ $blockReason }}</div>
		@endif
	</div>
	<div class="modal-footer">
		<button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
		@if($canUpdate)
			<button type="button" class="btn btn-primary" id="modUpdateGo"
				data-module="{{ $module->getName() }}"
				data-name="{{ $title }}"
				data-desc="{{ \Illuminate\Support\Str::limit($descPlain, 140) }}"
				data-version="{{ $uPublished }}"
				data-current="{{ $uVersion === '—' ? '' : $uVersion }}"
				data-author="{{ $author }}"
				data-type="{{ $typeLabel }}"
				data-tone=""
				data-icon="{{ $logo }}"><i class="icon-download"></i> {{ __('Update') }}</button>
		@else
			<button type="button" class="btn btn-primary" disabled><i class="icon-download"></i> {{ __('Update') }}</button>
		@endif
	</div>
</div>
