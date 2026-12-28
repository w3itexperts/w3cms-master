@php
	if (is_array($module)) {
		$module = (object) $module;
	}
	$author = $module->author ?? null;
	if (is_array($author)) {
		$author = $author['name'] ?? null;
	} elseif (is_object($author)) {
		$author = $author->name ?? null;
	}
	$author    = $author ?: ($module->author_email ?: 'W3CMS');
	$updated   = !empty($module->updated_at) ? \Illuminate\Support\Carbon::parse($module->updated_at)->diffForHumans() : '';
	$excerpt   = trim((string) ($module->excerpt ?? ''));
	$descPlain = $excerpt !== ''
		? trim(preg_replace('/\s+/', ' ', strip_tags($excerpt)))
		: trim(preg_replace('/\s+/', ' ', strip_tags((string) ($module->description ?? ''))));
	$descPlain = $descPlain !== '' ? $descPlain : __('No description provided yet.');
	$logo      = is_string($module->logo ?? null) && $module->logo !== '' ? $module->logo : null;
	$installed = !empty($module->installed);
	$updateAvailable = ! empty($module->update_available);
	$slug      = $module->slug;
	$title     = $module->title;
	$typeRaw   = $module->type ?? 'P';

	$classified = trim((string) ($module->classification_label ?? ''));
	if ($classified !== '') {
		$badgeLabel = $classified;
	} elseif (in_array($typeRaw, ['Core', 'Add-on', 'Core Extension'], true)) {
		$badgeLabel = $typeRaw;
	} elseif (! empty($module->parent_slug)) {
		$badgeLabel = __('Add-on');
	} elseif (! empty($module->is_core)) {
		$badgeLabel = __('Core');
	} else {
		$badgeLabel = $typeRaw === 'T' ? __('Theme') : __('Module');
	}

	$dlCount     = (int) ($module->downloads ?? 0);
	$likesCount  = (int) ($module->likes_count ?? 0);
	$ratingAvg   = isset($module->rating_average) ? (float) $module->rating_average : 0;
	$ratingCount = (int) ($module->rating_count ?? 0);
	$tags        = implode(' ', array_filter(array_map('trim', (array) ($module->tags ?? []))));
	$dataUpdated = $updated !== '' ? __('Updated') . ' ' . $updated : '';
	$fullStars   = (int) floor(max(0, min(5, $ratingAvg)));
	$minW3       = trim((string) ($module->minimum_w3cms_version ?? ''));
	$curW3       = (string) config('constants.version');
	$w3Ok        = $minW3 !== '' ? version_compare($curW3, $minW3, '>=') : null;
	$requiredDeps = [];
	foreach ((array) ($module->required_dependencies ?? []) as $requiredDep) {
		if (is_object($requiredDep)) {
			$requiredDep = (array) $requiredDep;
		}
		if (is_array($requiredDep)) {
			$requiredDeps[] = $requiredDep;
		}
	}
	$requirementsBlocked = ! empty($module->requirements_blocked);
@endphp
<div class="col-lg-4 col-md-6 am-item" data-id="{{ $slug }}" data-name="{{ $title }}" data-author="{{ $author }}" data-desc="{{ \Illuminate\Support\Str::limit($descPlain, 200) }}" data-tags="{{ $tags }}" data-updated="{{ $dataUpdated }}" data-installs="{{ number_format($dlCount) }}" data-installed="{{ $installed ? 1 : 0 }}" data-missing="0" data-type="{{ $badgeLabel }}">
	<article class="card h-100 am-card">
		<div class="card-body d-flex flex-column">
			<div class="d-flex align-items-start gap-3 am-head">
				@include('admin.modules.partials.module_identity', ['logo' => $logo, 'alt' => $title])
				<div class="am-head-copy">
					<h3>{{ $title }}</h3>
					<div class="am-by">{{ __('By') }} <span>{{ $author }}</span></div>
					<div class="am-meta" data-engagement-meta>
						<span class="am-stars" aria-hidden="true">
							@for($i = 1; $i <= 5; $i++)
								<span class="am-star{{ $i <= $fullStars ? ' is-on' : '' }}">{{ $i <= $fullStars ? '★' : '☆' }}</span>
							@endfor
						</span>
						<span class="am-rating-count">({{ number_format($ratingCount) }})</span> | 
						<span class="am-likes-count"><i class="icon-heart" aria-hidden="true"></i> {{ number_format($likesCount) }} {{ $likesCount === 1 ? __('like') : __('likes') }}</span> |
						<span class="am-install-count">{{ number_format($dlCount) }} {{ $dlCount === 1 ? __('Active Installation') : __('Active Installations') }}</span>
					</div>
				</div>
			</div>
			<div class="am-status-row">
				@if($updated !== '')
					<div class="am-updated"><i class="icon-calendar"></i> {{ __('Last updated:') }} <strong>{{ $updated }}</strong></div>
				@else
					<div class="am-updated"></div>
				@endif
				@if($w3Ok === true)
					<span class="am-req is-ok"><i class="icon-circle-check"></i> {{ __('Compatible with your W3CMS') }}</span>
				@elseif($w3Ok === false)
					<span class="am-req is-warn"><i class="icon-circle-x"></i> {{ __('Requires W3CMS :v+', ['v' => $minW3]) }}</span>
				@else
					<span class="am-req is-warn"><i class="icon-circle-x"></i> {{ __('Version Compatible Issue') }}</span>
				@endif
			</div>
			<p class="am-desc">{{ $descPlain }}</p>
			@if(count($requiredDeps))
				<div class="am-requires">
					<h4>{{ __('Additional modules are required') }}</h4>
					<ul>
						@foreach($requiredDeps as $requiredDep)
							@php
								$depTitle = trim((string) ($requiredDep['title'] ?? ''));
								$depSlug = trim((string) ($requiredDep['slug'] ?? ''));
								$depStatus = (string) ($requiredDep['status'] ?? 'missing');
								$depRange = trim((string) ($requiredDep['range'] ?? ''));
								$showRange = $depRange !== '' && $depRange !== __('any version');
							@endphp
							<li>
								<span class="am-dep-title">{{ $depTitle !== '' ? $depTitle : $depSlug }}</span>
								@if($showRange)
									<span class="am-dep-range">{{ $depRange }}</span>
								@endif
								<span class="am-dep-status is-{{ $depStatus }}">{{ $requiredDep['status_label'] ?? __('Missing') }}</span>
								@if($depSlug !== '')
									<a href="{{ route('modules.admin.module_details', ['slug' => $depSlug]) }}" data-details data-name="{{ $depTitle }}">{{ __('More Details') }}</a>
								@endif
							</li>
						@endforeach
					</ul>
				</div>
			@endif
			<div class="row g-2 am-actions mt-auto">
				<div class="col-6">
					@if($installed && $updateAvailable && !empty($module->installed_name))
						@if($requirementsBlocked)
							<button type="button" class="btn btn-primary w-100" disabled>{{ __('Update') }}</button>
						@else
							<a class="btn btn-primary w-100" href="{{ route('modules.admin.confirm_update', ['module' => $module->installed_name, 'published_version' => $module->published_version ?? '']) }}" data-bs-toggle="modal" data-bs-target="#AjaxModalBoxXl" title="{{ __('A newer published version is available') }}">{{ __('Update') }}</a>
						@endif
					@elseif($installed)
						<a class="btn btn-light w-100" data-installed-link href="{{ route('modules.admin.index') }}">{{ __('Installed') }}</a>
					@elseif($requirementsBlocked)
						<button type="button" class="btn btn-primary w-100" disabled>{{ __('Install Now') }}</button>
						<a class="btn btn-light w-100 d-none" data-installed-link href="{{ route('modules.admin.index') }}">{{ __('Installed') }}</a>
					@else
						<a class="btn btn-primary w-100" href="{{ route('modules.admin.install_confirm', ['slug' => $slug]) }}" data-bs-toggle="modal" data-bs-target="#AjaxModalBoxXl">{{ __('Install Now') }}</a>
						<a class="btn btn-light w-100 d-none" data-installed-link href="{{ route('modules.admin.index') }}">{{ __('Installed') }}</a>
					@endif
				</div>
				<div class="col-6"><a class="btn btn-light w-100" href="{{ route('modules.admin.module_details', ['slug' => $slug]) }}" data-details data-name="{{ $title }}">{{ __('View Details') }}</a></div>
			</div>
		</div>
	</article>
</div>
