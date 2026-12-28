@php
    $showQuickActions = $showQuickActions ?? false;
@endphp
@forelse ($submissions as $submission)
    @php
        $w3app = $submission->w3app;
        $thumb = $w3app?->fileUrl($w3app->icon) ?: $w3app?->coverUrl();
        $author = $w3app?->author;
    @endphp
    <tr>
        <td><input type="checkbox" class="form-check-input" aria-label="Select row"></td>
        <td>{{ $submissions->firstItem() + $loop->index }}</td>
        <td class="w3c-preview">
            @if ($thumb)
                <img src="{{ $thumb }}" alt="{{ $w3app?->title }}" width="54" height="40">
            @else
                <span class="text-muted">—</span>
            @endif
        </td>
        <td>
            @if ($w3app)
                <div class="w3c-name">{{ $w3app->title }}</div>
                <div class="w3c-amail">{{ $w3app->code }}</div>
            @else
                —
            @endif
        </td>
        <td>
            @if ($w3app)
                <span class="badge {{ $w3app->typeBadgeClass() }}">{{ $w3app->typeLabel() }}</span>
            @else
                —
            @endif
        </td>
        <td>{{ $submission->version?->version ?? '—' }}</td>
        <td>
            @if ($author)
                <div class="d-flex align-items-center gap-2">
                    <span class="w3pend-avatar">{{ strtoupper(substr($author->name, 0, 2)) }}</span>
                    {{ $author->name }}
                </div>
            @else
                —
            @endif
        </td>
        <td>
            @if ($submission->created_at)
                {{ $submission->created_at->format('M j, Y') }}<br>{{ $submission->created_at->format('g:i A') }}
            @else
                —
            @endif
        </td>
        @if ($showQuickActions)
            <td><span class="badge bg-secondary-subtle text-secondary">—</span></td>
        @endif
        <td><span class="badge {{ $submission->statusBadgeClass() }}">{{ $submission->statusLabel() }}</span></td>
        <td class="text-center w3pend-actions">
            <a class="btn btn-primary shadow btn-xs sharp me-1" href="{{ route('admin.appmanager.submissions.view', $submission->id) }}" title="{{ __('appmanager::appmanager.view') }}"><i class="icon-eye"></i></a>
            @if ($showQuickActions && in_array((int) $submission->review_status, [1, 2], true))
                <form method="post" action="{{ route('admin.appmanager.submissions.update', $submission->id) }}" class="d-inline" onsubmit="return confirm('{{ __('appmanager::appmanager.confirm_approve_submission') }}');">
                    @csrf
                    <input type="hidden" name="review_status" value="3">
                    <input type="hidden" name="review_type" value="{{ (int) $submission->review_type }}">
                    <input type="hidden" name="review_notes" value="{{ __('appmanager::appmanager.quick_approve_note') }}">
                    <button type="submit" class="btn btn-success shadow btn-xs sharp me-1" title="{{ __('appmanager::appmanager.approve') }}"><i class="icon-check"></i></button>
                </form>
                <form method="post" action="{{ route('admin.appmanager.submissions.update', $submission->id) }}" class="d-inline" onsubmit="return confirm('{{ __('appmanager::appmanager.confirm_reject_submission') }}');">
                    @csrf
                    <input type="hidden" name="review_status" value="4">
                    <input type="hidden" name="review_type" value="{{ (int) $submission->review_type }}">
                    <input type="hidden" name="review_notes" value="{{ __('appmanager::appmanager.quick_reject_note') }}">
                    <button type="submit" class="btn btn-danger shadow btn-xs sharp" title="{{ __('appmanager::appmanager.reject') }}"><i class="icon-close"></i></button>
                </form>
            @endif
        </td>
    </tr>
@empty
    <tr>
        <td colspan="{{ $showQuickActions ? 11 : 10 }}" class="text-center text-muted py-4">{{ __('appmanager::appmanager.no_submissions_found') }}</td>
    </tr>
@endforelse