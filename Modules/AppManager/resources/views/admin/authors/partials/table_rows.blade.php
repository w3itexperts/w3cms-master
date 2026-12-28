@forelse ($authors as $author)
    @php
        $initials = strtoupper(substr($author->name, 0, 2));
        $avatarUrl = $author->avatar
            ? \Modules\AppManager\App\Support\W3appStorage::url($author->avatar)
            : '';
    @endphp
    <tr data-author-id="{{ $author->id }}"
        data-name="{{ $author->name }}"
        data-email="{{ $author->email }}"
        data-company="{{ $author->company }}"
        data-type="{{ $author->author_type }}"
        data-status="{{ $author->status }}"
        data-apps="{{ $author->w3apps_count ?? 0 }}"
        data-rating="{{ number_format((float) ($author->avg_rating ?? 0), 1) }}"
        data-downloads="{{ (int) ($author->downloads_count ?? 0) }}"
        data-joined="{{ $author->created_at?->format('M j, Y') }}"
        data-initials="{{ $initials }}"
        data-color="#3b82f6"
        data-website="{{ $author->website }}"
        data-bio="{{ $author->bio }}"
        data-verification="{{ $author->verification_status }}"
        data-avatar-url="{{ $avatarUrl }}">
        <td><input type="checkbox" class="form-check-input w3au-row-check"></td>
        <td>{{ $authors->firstItem() + $loop->index }}</td>
        <td>
            <div class="w3au-person">
                <span class="w3au-avatar" style="background:#3b82f6">
                    @if($avatarUrl)
                        <img src="{{ $avatarUrl }}" alt="" onerror="this.remove()">
                    @endif
                    <span>{{ $initials }}</span>
                </span>
                <div>
                    <div class="fw-semibold">{{ $author->name }}</div>
                    <div class="small text-muted">{{ $author->email }}</div>
                </div>
            </div>
        </td>
        <td><span class="badge w3au-type w3au-type--{{ $author->author_type }}">{{ config('appmanager.author_type.'.$author->author_type, $author->author_type) }}</span></td>
        <td>{{ $author->company ?? '—' }}</td>
        <td>{{ $author->w3apps_count ?? 0 }}</td>
        <td>{{ number_format((int) ($author->downloads_count ?? 0)) }}</td>
        <td>
            @if ((float) ($author->avg_rating ?? 0) > 0)
                {{ number_format((float) $author->avg_rating, 1) }}
            @else
                <span class="text-muted">—</span>
            @endif
        </td>
        <td><span class="w3au-status w3au-status--{{ $author->status === 'active' ? 'active' : 'inactive' }}">{{ ucfirst($author->status) }}</span></td>
        <td>{{ $author->created_at?->format('M j, Y') }}</td>
        <td class="text-center w3au-actions">
            <button type="button" class="btn btn-warning shadow btn-xs sharp me-1 w3au-view" title="{{ __('appmanager::appmanager.view') }}"><i class="icon-eye"></i></button>
            <button type="button" class="btn btn-primary shadow btn-xs sharp me-1 w3au-edit" title="{{ __('appmanager::appmanager.edit') }}"><i class="icon-pencil"></i></button>
            <a href="{{ route('admin.appmanager.authors.destroy', $author->id) }}" class="btn btn-danger shadow btn-xs sharp w3au-delete" title="{{ __('appmanager::appmanager.delete') }}" data-alert_text="{{ __('appmanager::appmanager.confirm_delete_author') }}"><i class="icon-trash-2"></i></a>
        </td>
    </tr>
@empty
    <tr>
        <td colspan="11" class="text-center text-muted py-4">{{ __('appmanager::appmanager.no_authors_found') }}</td>
    </tr>
@endforelse