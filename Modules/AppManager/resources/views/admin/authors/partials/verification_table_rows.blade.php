@php
    $typeLabels = config('appmanager.author_type', []);
@endphp
@forelse ($authors as $author)
    @php
        $initials = strtoupper(substr($author->name, 0, 2));
        $ver = $author->verification_status;
    @endphp
    <tr data-author-id="{{ $author->id }}"
        data-name="{{ $author->name }}"
        data-email="{{ $author->email }}"
        data-company="{{ $author->company }}"
        data-type="{{ $author->author_type }}"
        data-verification="{{ $ver }}"
        data-status="{{ $author->status }}"
        data-initials="{{ $initials }}"
        data-website="{{ $author->website }}"
        data-bio="{{ $author->bio }}">
        <td><input type="checkbox" class="form-check-input w3av-row-check"></td>
        <td>{{ $authors->firstItem() + $loop->index }}</td>
        <td>
            <div class="w3av-person">
                <span class="w3av-avatar" style="background:#3b82f6">{{ $initials }}</span>
                <div>
                    <div class="fw-semibold">{{ $author->name }}</div>
                    <div class="small text-muted">{{ $author->email }}</div>
                </div>
            </div>
        </td>
        <td>{{ $author->company ?? '—' }}</td>
        <td><span class="badge w3av-type w3av-type--{{ $author->author_type }}">{{ $typeLabels[$author->author_type] ?? $author->author_type }}</span></td>
        <td>
            @if ($ver === 'verified')
                <span class="w3av-ver w3av-ver--ok"><i class="fa-solid fa-circle-check"></i> Verified</span>
            @elseif ($ver === 'rejected')
                <span class="w3av-ver w3av-ver--no"><i class="fa-solid fa-circle-xmark"></i> Rejected</span>
            @else
                <span class="w3av-ver w3av-ver--wait"><i class="icon-clock"></i> Pending</span>
            @endif
        </td>
        <td>
            @if ($author->status === 'active')
                <span class="badge bg-success-subtle text-success">Active</span>
            @else
                <span class="badge bg-danger-subtle text-danger">Inactive</span>
            @endif
        </td>
        <td class="text-center w3av-actions">
            <a href="{{ route('admin.appmanager.authors.index') }}" class="btn btn-warning shadow btn-xs sharp me-1" title="{{ __('appmanager::appmanager.view') }}"><i class="icon-eye"></i></a>
            @if ($ver === 'pending')
                <form method="post" action="{{ route('admin.appmanager.authors.update_verification', $author->id) }}" class="d-inline" onsubmit="return confirm('{{ __('appmanager::appmanager.confirm_verify_author') }}');">
                    @csrf
                    <input type="hidden" name="verification_status" value="verified">
                    <button type="submit" class="btn btn-success shadow btn-xs sharp me-1" title="{{ __('appmanager::appmanager.approve') }}"><i class="fa-solid fa-check"></i></button>
                </form>
                <form method="post" action="{{ route('admin.appmanager.authors.update_verification', $author->id) }}" class="d-inline" onsubmit="return confirm('{{ __('appmanager::appmanager.confirm_reject_author') }}');">
                    @csrf
                    <input type="hidden" name="verification_status" value="rejected">
                    <button type="submit" class="btn btn-danger shadow btn-xs sharp" title="{{ __('appmanager::appmanager.reject') }}"><i class="fa-solid fa-xmark"></i></button>
                </form>
            @elseif ($ver === 'rejected')
                <form method="post" action="{{ route('admin.appmanager.authors.update_verification', $author->id) }}" class="d-inline">
                    @csrf
                    <input type="hidden" name="verification_status" value="pending">
                    <button type="submit" class="btn btn-info shadow btn-xs sharp" title="{{ __('appmanager::appmanager.mark_pending') }}"><i class="fa-solid fa-rotate-right"></i></button>
                </form>
            @endif
        </td>
    </tr>
@empty
    <tr>
        <td colspan="8" class="text-center text-muted py-4">{{ __('appmanager::appmanager.no_verification_authors_found') }}</td>
    </tr>
@endforelse