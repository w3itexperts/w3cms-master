@forelse ($versions as $version)
    <tr>
        <td><input type="checkbox" class="form-check-input" aria-label="Select row"></td>
        <td>{{ $versions->firstItem() + $loop->index }}</td>
        <td>
            @if ($version->w3app)
                <div class="d-flex align-items-center gap-2">
                    <img class="w3ver-thumb" src="{{ $version->w3app->previewUrl() }}" alt="">
                    <div>
                        <div class="fw-semibold">{{ $version->w3app->title }}</div>
                        <div class="small text-muted">{{ $version->w3app->code }}</div>
                    </div>
                </div>
            @else
                —
            @endif
        </td>
        <td><span class="badge w3ver-badge-version">{{ $version->version }}</span></td>
        <td><span class="badge {{ $version->releaseTypeBadgeClass() }}">{{ $version->releaseTypeLabel() }}</span></td>
        <td><span class="badge {{ $version->developmentStatusBadgeClass() }}">{{ $version->developmentStatusLabel() }}</span></td>
        <td><span class="badge {{ $version->releaseStatusBadgeClass() }}">{{ $version->releaseStatusLabel() }}</span></td>
        <td class="text-muted">{{ $version->released_at?->format('M j, Y') ?? '—' }}</td>
        <td class="w3ver-pkg">
            @if ($version->package_file)
                <a href="{{ $version->package_file }}" class="w3ver-pkg-link"><i class="icon-download"></i> {{ basename($version->package_file) }}</a>
            @else
                —
            @endif
        </td>
        <td class="w3ver-note">{{ \Illuminate\Support\Str::limit(strip_tags($version->release_notes ?? ''), 80) }}</td>
        <td class="text-center">
            <div class="d-inline-flex gap-1 w3ver-actions">
                <a href="{{ route('admin.appmanager.w3apps.view', $version->w3app_id) }}" class="btn btn-light shadow btn-xs sharp" title="{{ __('appmanager::appmanager.view') }}"><i class="icon-eye"></i></a>
                <a href="{{ route('admin.appmanager.versions.edit', $version->id) }}" class="btn btn-primary shadow btn-xs sharp" title="{{ __('appmanager::appmanager.edit') }}"><i class="icon-pencil"></i></a>
                <a href="{{ route('admin.appmanager.versions.destroy', $version->id) }}" class="btn btn-danger shadow btn-xs sharp deleteRecord" title="{{ __('appmanager::appmanager.delete') }}" data-alert_text="{{ __('appmanager::appmanager.confirm_delete_version') }}"><i class="icon-trash-2"></i></a>
            </div>
        </td>
    </tr>
@empty
    <tr>
        <td colspan="12" class="text-center text-muted py-4">{{ __('appmanager::appmanager.no_versions_found') }}</td>
    </tr>
@endforelse