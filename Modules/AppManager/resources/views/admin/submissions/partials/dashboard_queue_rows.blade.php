@forelse ($recentSubmissions as $submission)
    @php
        $w3app = $submission->w3app;
        $author = $w3app?->author;
    @endphp
    <tr>
        <td>{{ $loop->iteration }}</td>
        <td>
            <div class="d-flex align-items-center gap-2">
                <span class="w3rev-item-ico w3rev-item-ico--primary" aria-hidden="true"><i class="icon-layers"></i></span>
                <span class="w3c-name">{{ $w3app?->title ?? '—' }}</span>
            </div>
        </td>
        <td>
            @if ($w3app)
                <span class="badge {{ $w3app->typeBadgeClass() }}">{{ $w3app->typeLabel() }}</span>
            @else
                —
            @endif
        </td>
        <td>
            @if ($author)
                <div class="d-flex align-items-center gap-2">
                    <span class="w3rev-avatar">{{ strtoupper(substr($author->name, 0, 2)) }}</span>
                    <span>{{ $author->name }}</span>
                </div>
            @else
                —
            @endif
        </td>
        <td>{{ $submission->created_at?->format('M j, Y') ?? '—' }}</td>
        <td><span class="badge bg-secondary-subtle text-secondary">—</span></td>
        <td><span class="badge {{ $submission->statusBadgeClass() }}">{{ $submission->statusLabel() }}</span></td>
        <td class="text-center">
            <a class="btn btn-warning shadow btn-xs sharp" href="{{ route('admin.appmanager.submissions.view', $submission->id) }}" title="{{ __('appmanager::appmanager.view') }}"><i class="icon-eye"></i></a>
        </td>
    </tr>
@empty
    <tr>
        <td colspan="8" class="text-center text-muted py-4">{{ __('appmanager::appmanager.no_submissions_found') }}</td>
    </tr>
@endforelse