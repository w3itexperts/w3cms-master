<div class="installed-modules-page add-modules-page">
	@if(empty($module))
		<div class="mod-note danger">{{ $api_error ?: __('Unable to fetch module details.') }}</div>
	@else
		@php
			$author      = data_get($module, 'author.name');
			if (! is_string($author) || $author === '') {
				$authorRaw = $module['author'] ?? null;
				$author    = is_string($authorRaw) && $authorRaw !== '' ? $authorRaw : ($module['author_email'] ?? 'W3CMS');
			}
			$isCore      = ! empty($module['is_core']);
			$typeLabel   = trim((string) ($module['classification_label'] ?? ''));
			if ($typeLabel === '') {
				$typeLabel = in_array(($module['type'] ?? 'P'), ['T'], true)
					? __('Theme')
					: (! empty($module['parent_slug']) ? __('Add-on') : ($isCore ? __('Core') : __('Module')));
			}
			$screens     = array_values(array_filter((array) ($module['screenshots'] ?? []), function ($src) {
				return is_string($src) && str_starts_with($src, 'http');
			}));
			$docsLink    = is_string($module['documentation_link'] ?? null) ? trim($module['documentation_link']) : '';
			if ($docsLink !== '' && (! filter_var($docsLink, FILTER_VALIDATE_URL) || ! preg_match('#^https?://#i', $docsLink))) {
				$docsLink = '';
			}
			$logo        = is_string($module['logo'] ?? null) && \App\Support\ModuleKind::isIconUrl($module['logo']) ? $module['logo'] : null;
			$downloads   = (int) ($module['downloads'] ?? 0);
			$version     = (string) ($module['version'] ?? '');
			$size        = (string) ($module['size'] ?? '');
			$released    = (string) ($module['launching_date'] ?? '');
			$tags        = $module['tags'] ?? [];
			if (is_string($tags)) {
				$tags = explode(',', $tags);
			}
			$tags = array_slice(array_values(array_filter(array_map('trim', (array) $tags))), 0, 5);
			$features = [];
			if (!empty($module['feature_tags'])) {
				$features = array_values(array_filter(array_map('trim', explode(',', (string) $module['feature_tags']))));
			}
			$allowedTags = ['p','br','strong','b','em','i','u','s','ul','ol','li','a','img','h1','h2','h3','h4','h5','h6','blockquote','pre','code','table','thead','tbody','tr','th','td','hr','figure','figcaption','span','div','small','sup','sub','del','ins','dl','dt','dd'];
			$descHtml    = is_string($module['description'] ?? null) && $module['description'] !== ''
				? strip_tags($module['description'], '<' . implode('><', $allowedTags) . '>')
				: '';
			$changelogVersions = is_array($module['versions'] ?? null) ? $module['versions'] : [];
			$storeSlug   = trim((string) ($module['slug'] ?? ''));
			$likesCount  = (int) ($module['likes_count'] ?? 0);
			$ratingAvg   = isset($module['rating_average']) && $module['rating_average'] !== '' ? (float) $module['rating_average'] : null;
			$ratingCount = (int) ($module['rating_count'] ?? 0);
			$reviews     = is_array($reviews_payload['reviews'] ?? null) ? $reviews_payload['reviews'] : [];
			$techLabel   = trim((string) ($module['technology'] ?? ''));
			if ($techLabel === '') {
				$techMap = ['L' => 'Laravel', 'PD' => 'Python Django', 'C' => 'CodeIgniter', 'Ck' => 'CakePHP'];
				$techCode = (string) ($module['technology_platform'] ?? '');
				$techLabel = $techMap[$techCode] ?? '';
			}
			$reqW3     = trim((string) ($module['minimum_w3cms_version'] ?? ''));
			$reqPhp    = trim((string) ($module['minimum_php_version'] ?? ''));
			$curW3     = (string) config('constants.version');
			$curPhp    = PHP_VERSION;
			$curLaravel = app()->version();
			$w3Ok      = $reqW3 !== '' ? version_compare($curW3, $reqW3, '>=') : null;
			$phpOk     = $reqPhp !== '' ? version_compare($curPhp, $reqPhp, '>=') : null;
			$dependencies = is_array($module['dependencies'] ?? null) ? $module['dependencies'] : [];
		@endphp
		<div class="add-modules-page" id="modDetailEngagement" data-marketplace-slug="{{ $storeSlug }}">
		<div class="md-hero">
			<div class="md-hero-main">
				@include('admin.modules.partials.module_identity', ['logo' => $logo, 'alt' => $module['title'], 'class' => 'md-hero-icon'])
				<div class="md-hero-text">
					<h4 class="md-hero-title">{{ $module['title'] }}</h4>
					<div class="md-hero-badges">
						<span class="md-badge-solid">{{ $typeLabel }}</span>
						@if($isCore)
							<span class="md-badge-soft">{{ __('Official') }}</span>
						@endif
						<span class="md-by">{{ __('by') }} {{ $author }} @if($isCore)<i class="icon-circle-check"></i>@endif</span>
					</div>
					@if(!empty($tags))
						<div class="md-tags">
							@foreach($tags as $tag)
								<span class="md-tag">{{ $tag }}</span>
							@endforeach
						</div>
					@endif
				</div>
			</div>
			<div class="md-hero-actions">
				@if(!empty($module['update_available']) && !empty($module['installed_name']))
					<a class="btn btn-primary md-install" href="{{ route('modules.admin.confirm_update', ['module' => $module['installed_name'], 'published_version' => $module['published_version'] ?? '']) }}" data-bs-toggle="modal" data-bs-target="#AjaxModalBoxXl"><i class="icon-download"></i> {{ __('Update') }}</a>
				@elseif(!empty($module['installed']))
					<span class="btn btn-primary md-install disabled">{{ __('Installed') }}</span>
				@else
					<a class="btn btn-primary md-install" href="{{ route('modules.admin.install_confirm', ['slug' => $module['slug']]) }}" data-bs-toggle="modal" data-bs-target="#AjaxModalBoxXl"><i class="icon-upload"></i> {{ __('Install Now') }}</a>
				@endif
			</div>
		</div>

		<div class="md-meta" data-engagement-meta>
			<span class="md-meta-item">
				@if($ratingAvg !== null && $ratingCount > 0)
					@include('admin.modules.partials.star_rating', ['average' => $ratingAvg, 'count' => $ratingCount])
				@else
					<span class="am-star am-star--muted" aria-hidden="true">☆☆☆☆☆</span>
					<span class="am-rating-score text-secondary">({{ __('No ratings yet') }})</span>
				@endif
			</span>
			<span class="md-meta-item"><i class="icon-heart"></i> <strong data-likes-count>{{ number_format($likesCount) }}</strong> {{ __('likes') }}</span>
			<span class="md-meta-item"><i class="icon-trending-up"></i> <strong>{{ number_format($downloads) }}</strong> {{ __('installations') }}</span>
			<span class="md-meta-item"><i class="icon-calendar"></i> {{ __('Last updated:') }} <strong>{{ $module['updated_at_human'] ?: __('Not available') }}</strong></span>
			@if($docsLink !== '')
				<span class="md-meta-item"><a class="md-docs" href="{{ $docsLink }}" target="_blank" rel="noopener">{{ __('Documentation') }}</a></span>
			@endif
		</div>

		<div class="mod-tabs" id="modDetailTabs">
			<button type="button" class="is-active" data-panel="overview">{{ __('Overview') }}</button>
			<button type="button" data-panel="screenshots">{{ __('Screenshots') }}</button>
			<button type="button" data-panel="dependencies">{{ __('Dependencies') }}</button>
			<button type="button" data-panel="changelog">{{ __('Changelog') }}</button>
			<button type="button" data-panel="requirements">{{ __('Requirements') }}</button>
			<button type="button" data-panel="reviews">{{ __('Reviews') }}</button>
		</div>
		<div id="modDetailPanels">
			<div data-panel-body="overview">
				<div class="row g-3">
					<div class="col-12 col-xl-7">
						<div class="md-card">
							<h5 class="md-card-title">{{ __('Description') }}</h5>
							@if($descHtml !== '')
								<div class="md-text mb-0">{!! $descHtml !!}</div>
							@else
								<p class="md-text mb-0">{{ __('No description provided yet.') }}</p>
							@endif
						</div>
						<div class="md-card">
							<h5 class="md-card-title">{{ __('Key Features') }}</h5>
							<div class="mod-feature-list md-features">
								@if(!empty($features))
									@foreach($features as $feature)
										<div><i class="icon-circle-check"></i> {{ $feature }}</div>
									@endforeach
								@else
									<p class="md-text text-secondary mb-0">{{ __('No key features listed.') }}</p>
								@endif
							</div>
						</div>
						@if(!empty($module['installed']))
							<div class="md-note">
								<i class="icon-info"></i>
								<div>{{ __('This module is installed on your system. You can activate it from the Installed Modules page.') }}</div>
							</div>
						@endif
					</div>
					<div class="col-12 col-xl-5">
						<div class="md-card">
							<h5 class="md-card-title">{{ __('Module Information') }}</h5>
							<div class="md-info">
								@if($version !== '')
									<div class="md-info-row"><span>{{ __('Version') }}</span><strong>{{ $version }}</strong></div>
								@endif
								<div class="md-info-row"><span>{{ __('Type') }}</span><strong>{{ $typeLabel }}</strong></div>
								<div class="md-info-row"><span>{{ __('Author') }}</span><strong @if($isCore) class="md-ok" @endif>{{ $author }} @if($isCore)<i class="icon-circle-check"></i>@endif</strong></div>
								<div class="md-info-row"><span>{{ __('Technology') }}</span><strong>{{ $techLabel !== '' ? $techLabel : __('Not specified') }}</strong></div>
								<div class="md-info-row"><span>{{ __('Requires W3CMS') }}</span><strong>{{ $reqW3 !== '' ? $reqW3.'+' : __('Not specified') }}</strong></div>
								<div class="md-info-row"><span>{{ __('Requires PHP') }}</span><strong>{{ $reqPhp !== '' ? $reqPhp.'+' : __('Not specified') }}</strong></div>
								@if($size !== '')
									<div class="md-info-row"><span>{{ __('Package Size') }}</span><strong>{{ $size }}</strong></div>
								@endif
								@if($released !== '')
									<div class="md-info-row"><span>{{ __('Released') }}</span><strong>{{ $released }}</strong></div>
								@endif
								<div class="md-info-row"><span>{{ __('Downloads') }}</span><strong>{{ number_format($downloads) }}</strong></div>
							</div>
						</div>
					</div>
				</div>
			</div>
			<div data-panel-body="screenshots" hidden>
				@if(!empty($screens))
					<div class="row g-2">
						@foreach($screens as $shot)
							<div class="col-6 mb-2"><a href="{{ $shot }}" target="_blank" rel="noopener"><img class="img-fluid rounded border" src="{{ $shot }}" alt="{{ $module['title'] }}"></a></div>
						@endforeach
					</div>
				@else
					<p class="text-secondary mb-0">{{ __('No screenshots available.') }}</p>
				@endif
			</div>
			<div data-panel-body="dependencies" hidden>
				@if(!empty($dependencies))
					<div class="mod-section mb-0">
						<h6>{{ __('Required Modules') }}</h6>
						@foreach($dependencies as $dep)
							@php
								$depTitle = is_array($dep) ? ($dep['title'] ?? $dep['slug'] ?? __('Unknown module')) : __('Unknown module');
								$depMin = is_array($dep) ? trim((string) ($dep['minimum_version'] ?? '')) : '';
								$depInstalled = is_array($dep) && ! empty($dep['installed']);
							@endphp
							<div class="mod-check mb-2">
								<i class="{{ $depInstalled ? 'icon-circle-check' : 'icon-info' }}"></i>
								<div>
									{{ $depTitle }}
									@if($depMin !== '')
										<small>{{ __('Minimum version') }} {{ $depMin }}</small>
									@endif
									<small>{{ $depInstalled ? __('Installed on this site') : __('Not installed on this site') }}</small>
								</div>
							</div>
						@endforeach
					</div>
				@else
					<div class="mod-note info">{{ __('No required modules are listed for this package.') }}</div>
				@endif
			</div>
			<div data-panel-body="changelog" hidden>
				@if(!empty($changelogVersions))
					<ol class="md-changelog">
						@foreach($changelogVersions as $entry)
							@php
								$entry = is_array($entry) ? $entry : (array) $entry;
								$entryVersion = trim((string) ($entry['version'] ?? ''));
								$entryDate = trim((string) ($entry['release_date'] ?? ''));
								if ($entryDate === '' && ! empty($entry['released_at'])) {
									$entryDate = \Illuminate\Support\Carbon::parse($entry['released_at'])->toDateString();
								} elseif ($entryDate === '' && ! empty($entry['created_at'])) {
									$entryDate = \Illuminate\Support\Carbon::parse($entry['created_at'])->toDateString();
								}
								$entryDateLabel = $entryDate !== ''
									? \Illuminate\Support\Carbon::parse($entryDate)->format('M j, Y')
									: '';
								$entryNotes = is_string($entry['release_notes'] ?? null) ? trim(strip_tags($entry['release_notes'], '<p><br><strong><b><em><i><u><ul><ol><li><h4><h5><h6>')) : '';
								$entryType = trim((string) ($entry['release_type_label'] ?? $entry['release_type'] ?? ''));
								$isLatest = ! empty($entry['is_latest']);
							@endphp
							<li class="md-changelog-item{{ $isLatest ? ' is-latest' : '' }}">
								<span class="md-changelog-node" aria-hidden="true"></span>
								<article class="md-changelog-card">
									<div class="md-changelog-head">
										<h6 class="md-changelog-version">{{ __('Version') }} {{ $entryVersion !== '' ? $entryVersion : __('Unknown') }}</h6>
										<div class="md-changelog-badges">
											@if($isLatest)
												<span class="md-changelog-badge is-latest">{{ __('Latest') }}</span>
											@endif
											@if($entryType !== '')
												<span class="md-changelog-badge">{{ $entryType }}</span>
											@endif
										</div>
									</div>
									@if($entryDateLabel !== '')
										<div class="md-changelog-date"><i class="icon-calendar"></i> {{ $entryDateLabel }}</div>
									@endif
									@if($entryNotes !== '')
										<div class="md-changelog-notes md-text">{!! $entryNotes !!}</div>
									@else
										<p class="md-changelog-empty">{{ __('No release notes provided for this version.') }}</p>
									@endif
								</article>
							</li>
						@endforeach
					</ol>
				@else
					<div class="mod-note info mb-0">{{ __('No published version history is available for this package.') }}</div>
				@endif
			</div>
			<div data-panel-body="requirements" hidden>
				<div class="mod-facts">
					<div class="mod-fact"><i class="icon-layers"></i><div><small>{{ __('Requires W3CMS') }}</small><strong>{{ $reqW3 !== '' ? $reqW3.'+' : __('Not specified') }}</strong></div></div>
					<div class="mod-fact"><i class="icon-code"></i><div><small>{{ __('Requires PHP') }}</small><strong>{{ $reqPhp !== '' ? $reqPhp.'+' : __('Not specified') }}</strong></div></div>
					<div class="mod-fact"><i class="icon-layers"></i><div><small>{{ __('Requires Laravel') }}</small><strong>{{ __('Not specified') }}</strong></div></div>
				</div>
				<div class="mod-facts mt-2">
					<div class="mod-fact"><i class="icon-layers"></i><div><small>{{ __('This site W3CMS') }}</small><strong>{{ $curW3 }}</strong></div></div>
					<div class="mod-fact"><i class="icon-code"></i><div><small>{{ __('This server PHP') }}</small><strong>{{ $curPhp }}</strong></div></div>
					<div class="mod-fact"><i class="icon-layers"></i><div><small>{{ __('This site Laravel') }}</small><strong>{{ $curLaravel }}</strong></div></div>
				</div>
				@if($w3Ok === true)
					<div class="mod-compat"><i class="icon-circle-check"></i><div><strong>{{ __('W3CMS version meets the package requirement') }}</strong><span>{{ __('Required :req+. This site is :cur.', ['req' => $reqW3, 'cur' => $curW3]) }}</span></div></div>
				@elseif($w3Ok === false)
					<div class="mod-compat"><i class="icon-circle-x"></i><div><strong>{{ __('W3CMS version is below the package requirement') }}</strong><span>{{ __('Required :req+. This site is :cur.', ['req' => $reqW3, 'cur' => $curW3]) }}</span></div></div>
				@else
					<div class="mod-compat"><i class="icon-info"></i><div><strong>{{ __('W3CMS requirement is not specified') }}</strong><span>{{ __('This site is running W3CMS :cur.', ['cur' => $curW3]) }}</span></div></div>
				@endif
				@if($phpOk === true)
					<div class="mod-compat mb-0"><i class="icon-circle-check"></i><div><strong>{{ __('PHP version meets the package requirement') }}</strong><span>{{ __('Required :req+. This server is :cur.', ['req' => $reqPhp, 'cur' => $curPhp]) }}</span></div></div>
				@elseif($phpOk === false)
					<div class="mod-compat mb-0"><i class="icon-circle-x"></i><div><strong>{{ __('PHP version is below the package requirement') }}</strong><span>{{ __('Required :req+. This server is :cur.', ['req' => $reqPhp, 'cur' => $curPhp]) }}</span></div></div>
				@else
					<div class="mod-compat mb-0"><i class="icon-info"></i><div><strong>{{ __('PHP requirement is not specified') }}</strong><span>{{ __('This server is running PHP :cur.', ['cur' => $curPhp]) }}</span></div></div>
				@endif
			</div>
			<div data-panel-body="reviews" hidden>
				<div class="md-card mb-0" id="mdReviewsListCard">
					<h5 class="md-card-title">{{ __('Community reviews') }}</h5>
					@if($ratingAvg !== null && $ratingCount > 0)
						<p class="md-text text-secondary">{{ __('Average rating') }} <strong id="mdRatingAverage">{{ number_format($ratingAvg, 1) }}</strong> · <span id="mdRatingCount">{{ number_format($ratingCount) }}</span> {{ __('approved reviews') }}</p>
					@else
						<p class="md-text text-secondary" id="mdRatingSummary">{{ __('No approved reviews yet.') }}</p>
					@endif
					<div id="mdReviewsList">
						@if(!empty($reviews))
							@foreach($reviews as $rev)
								@php $rev = is_array($rev) ? $rev : (array) $rev; @endphp
								<div class="md-review-item border-bottom pb-3 mb-3">
									<div class="d-flex justify-content-between gap-2 mb-1">
										<strong>{{ $rev['author_name'] ?? __('User') }}</strong>
										<span class="text-secondary small">{{ isset($rev['created_at']) ? \Illuminate\Support\Carbon::parse($rev['created_at'])->diffForHumans() : '' }}</span>
									</div>
									<div class="am-star mb-1" aria-hidden="true">{{ str_repeat('★', (int) ($rev['rating'] ?? 0)) }}{{ str_repeat('☆', max(0, 5 - (int) ($rev['rating'] ?? 0))) }}</div>
									@if(!empty($rev['title']))
										<div class="fw-semibold">{{ $rev['title'] }}</div>
									@endif
									@if(!empty($rev['review']))
										<p class="md-text mb-0">{{ $rev['review'] }}</p>
									@endif
								</div>
							@endforeach
						@else
							<p class="md-text text-secondary mb-0" id="mdReviewsEmpty">{{ __('No approved reviews to display yet.') }}</p>
						@endif
					</div>
				</div>
			</div>
		</div>
		</div>
	@endif
</div>
