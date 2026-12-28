@php
	$protectedModules = $protectedModules ?? [];
	$updateInfo = $updateInfo ?? [];
	$dependencySummaries = $dependencySummaries ?? [];
@endphp
@if(count($modules))
<div class="card im-table-card" id="imTableCard">
	<div class="card-body p-0 table-responsive">
		<table class="table im-table mb-0">
			<thead>
				<tr>
					<th scope="col" class="im-col-check"><input type="checkbox" class="form-check-input" id="imSelectAll" aria-label="{{ __('Select all modules on this page') }}"></th>
					<th scope="col" class="im-col-num">#</th>
					<th scope="col" class="width320">{{ __('Module') }}</th>
					<th scope="col">{{ __('Description') }}</th>
					<th scope="col">{{ __('Status') }}</th>
					<th scope="col" class="im-col-auto">{{ __('Auto-update') }}</th>
					<th scope="col" class="text-end">{{ __('Actions') }}</th>
				</tr>
			</thead>
			<tbody>
				@foreach($modules as $module)
					@php
						$name            = $module->getName();
						$title           = trim((string) $module->get('title')) ?: $name;
						$author_name           = trim((string) $module->get('author')) ?? '';
						$author_uri           = trim((string) $module->get('author_uri')) ?? 'javascript:void(0);';
						$desc            = trim((string) $module->getDescription());
						$version         = trim((string) $module->get('version'));
						$parent          = trim((string) $module->get('parent'));
						$isEnabled       = $module->isEnabled();
						$kind            = \App\Support\ModuleKind::kind($module, $protectedModules);
						$type            = $kind === 'module' ? 'standard' : $kind;
						$typeLabel       = \App\Support\ModuleKind::label($kind);
						$isProtected     = $kind === \App\Support\ModuleKind::CORE
							|| in_array($name, $protectedModules, true);
						$autoUpdate      = (bool) $module->get('auto_update');
						$confirmEnable   = route('modules.admin.confirm_enable', ['module' => $name]);
						$confirmDisable  = route('modules.admin.confirm_disable', ['module' => $name]);
						$confirmDelete   = route('modules.admin.confirm_delete', ['module' => $name]);
						$confirmUpdate   = route('modules.admin.confirm_update', ['module' => $name]);
						$rowDetailsUrl   = route('modules.admin.row_details', ['module' => $name]);
						$rowUpdate       = $updateInfo[$name] ?? [];
						$updateAvailable = ! empty($rowUpdate['update_available']);
						$publishedVersion = trim((string) ($rowUpdate['published_version'] ?? ''));
						$summary = $dependencySummaries[$name] ?? [
							'requires' => [],
							'required_by' => [],
							'parent' => null,
							'addons' => [],
							'warnings' => [],
							'activate_blocked' => false,
							'deactivate_blocked' => false,
							'delete_blocked' => false,
						];
						$allowActivate = ! $isProtected && ! $isEnabled && empty($summary['activate_blocked']);
						$allowDeactivate = ! $isProtected && $isEnabled && empty($summary['deactivate_blocked']);
						$allowDelete = ! $isProtected && ! $isEnabled && empty($summary['delete_blocked']);
					@endphp
					<tr class="im-row{{ $updateAvailable ? ' has-update' : '' }}" data-module="{{ $name }}">
						<td class="im-col-check"><input type="checkbox" class="form-check-input im-check" value="{{ $name }}" data-allow-activate="{{ $allowActivate ? '1' : '0' }}" data-allow-deactivate="{{ $allowDeactivate ? '1' : '0' }}" data-allow-delete="{{ $allowDelete ? '1' : '0' }}" aria-label="{{ __('Select') }} {{ $title }}"></td>
						<td class="im-num">{{ $loop->iteration }}</td>
						<td>
							<div class="im-module">
								<div class="im-module-copy">
									<div class="im-module-name">
										<a href="{{ $rowDetailsUrl }}" data-load-canvas="#moduleDetailsDrawer">{{ $title }}</a>
									</div>
								</div>
							</div>
						</td>
						<td class="im-desc">
							<div class="im-desc-text">{{ $desc !== '' ? $desc : __('No description provided') }}</div>
							<div class="im-desc-meta">
								{{ $version !== '' ? __('Version') . ' ' . $version : __('Version not specified') }} 
								@if ($typeLabel) <span class="px-2">|</span> {{ $typeLabel }}  @endif
								@if ($author_name) <span class="px-2">|</span> {{ __('By') }} <a href="{{$author_uri}}" class="btn-link" target="_blank"> {{ $author_name }}</a> @endif 
							</div>
							@if($updateAvailable && $publishedVersion !== '')
								<div class="im-update-msg">
									{{ __('New version :version available', ['version' => $publishedVersion]) }}
									<span class="px-1">|</span>
									<a href="{{ $confirmUpdate }}" data-load-modal>{{ __('Update now') }}</a>
								</div>
							@endif
							@if(!empty($summary['requires']))
								<div class="im-dep-line"><span class="fw-semibold">{{ __('Requires:') }}</span>
									@foreach($summary['requires'] as $related)
										@if(!$loop->first), @endif
										@if(!empty($related['name']))
											<a href="{{ route('modules.admin.row_details', ['module' => $related['name']]) }}" data-load-canvas="#moduleDetailsDrawer">{{ $related['title'] }}</a>
										@else
											{{ $related['title'] }}
										@endif
									@endforeach
								</div>
							@endif
							@if(!empty($summary['required_by']))
								<div class="im-dep-line"><span class="fw-semibold">{{ __('Required by:') }}</span>
									@foreach($summary['required_by'] as $related)
										@if(!$loop->first), @endif
										@if(!empty($related['name']))
											<a href="{{ route('modules.admin.row_details', ['module' => $related['name']]) }}" data-load-canvas="#moduleDetailsDrawer">{{ $related['title'] }}</a>
										@else
											{{ $related['title'] }}
										@endif
									@endforeach
								</div>
							@endif
							@if(!empty($summary['parent']))
								<div class="im-dep-line"><span class="fw-semibold">{{ __('Parent:') }}</span>
									@if(!empty($summary['parent']['name']))
										<a href="{{ route('modules.admin.row_details', ['module' => $summary['parent']['name']]) }}" data-load-canvas="#moduleDetailsDrawer">{{ $summary['parent']['title'] }}</a>
									@else
										{{ $summary['parent']['title'] }}
									@endif
								</div>
							@elseif($parent !== '')
								<div class="im-dep-line"><span class="fw-semibold">{{ __('Parent:') }}</span> {{ $parent }}</div>
							@endif
							@if(!empty($summary['addons']))
								<div class="im-dep-line"><span class="fw-semibold">{{ __('Add-ons:') }}</span>
									@foreach($summary['addons'] as $related)
										@if(!$loop->first), @endif
										@if(!empty($related['name']))
											<a href="{{ route('modules.admin.row_details', ['module' => $related['name']]) }}" data-load-canvas="#moduleDetailsDrawer">{{ $related['title'] }}</a>
										@else
											{{ $related['title'] }}
										@endif
									@endforeach
								</div>
							@endif
							@foreach(($summary['warnings'] ?? []) as $warning)
								<div class="im-dep-warn">{{ $warning }}</div>
							@endforeach
							@if(!empty($summary['deactivate_blocked']))
								<div class="im-dep-note">{{ __('Note: This module cannot be deactivated until the modules that require it are deactivated.') }}</div>
							@endif
							@if(!empty($summary['delete_blocked']))
								<div class="im-dep-note">{{ __('Note: This module cannot be deleted until the modules that require it are deleted.') }}</div>
							@endif
						</td>
						<td>
							@if($isEnabled)
								<span class="im-status is-active"><i class="icon-circle-check"></i> {{ __('Active') }}</span>
							@else
								<span class="im-status is-inactive"><i class="icon-circle-x"></i> {{ __('Inactive') }}</span>
							@endif
						</td>
						<td class="im-col-auto">
							<div class="form-check form-switch im-switch">
								<input class="form-check-input im-auto" type="checkbox" role="switch" aria-label="{{ __('Auto-update') }} {{ $title }}" {{ $autoUpdate ? 'checked' : '' }}>
							</div>
						</td>
						<td class="text-end">
							<div class="im-actions">
								<div class="dropdown">
									<button type="button" class="btn btn-sm btn-light im-kebab" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="{{ __('More actions for') }} {{ $title }}">
										<i class="icon-ellipsis"></i>
									</button>
									<div class="dropdown-menu dropdown-menu-end">
										<a href="{{ $rowDetailsUrl }}" class="dropdown-item" data-load-canvas="#moduleDetailsDrawer">{{ __('Details') }}</a>
										@if(!$isProtected)
											@if($isEnabled)
												@if($allowDeactivate)
													<a href="{{ $confirmDisable }}" class="dropdown-item" data-load-modal>{{ __('Deactivate') }}</a>
												@else
													<button type="button" class="dropdown-item" disabled>{{ __('Deactivate') }}</button>
												@endif
											@else
												@if($allowActivate)
													<a href="{{ $confirmEnable }}" class="dropdown-item" data-load-modal>{{ __('Activate') }}</a>
												@else
													<button type="button" class="dropdown-item" disabled>{{ __('Activate') }}</button>
												@endif
											@endif
											@if(empty($summary['delete_blocked']))
												<a href="{{ $confirmDelete }}" class="dropdown-item" data-load-modal>{{ __('Delete') }}</a>
											@else
												<button type="button" class="dropdown-item" disabled>{{ __('Delete') }}</button>
											@endif
										@endif
										<a href="{{ $confirmUpdate }}" class="dropdown-item" data-load-modal>{{ __('Update') }}</a>
									</div>
								</div>
							</div>
						</td>
					</tr>
				@endforeach
			</tbody>
		</table>
	</div>
</div>
@endif
