@forelse ($submissions as $submission)
    @php
        $w3app = $submission->w3app;
        $author = $w3app?->author;
        $reviewer = $submission->reviewer_id ? \App\Models\User::query()->find($submission->reviewer_id) : null;
    @endphp
    <tr>
        <td>{{ $submissions->firstItem() + $loop->index }}</td>
        <td>
            <div class="w3c-name">{{ $w3app?->title ?? '—' }}</div>
            <div class="w3c-amail text-muted">{{ $w3app?->code ?? '' }}</div>
        </td>
        <td>
            @if ($w3app)
                <span class="badge {{ $w3app->typeBadgeClass() }}">{{ $w3app->typeLabel() }}</span>
            @else
                —
            @endif
        </td>
        <td>{{ $submission->version?->version ?? '—' }}</td>
        <td>{{ $author?->name ?? '—' }}</td>
        <td><span class="badge {{ $submission->statusBadgeClass() }}">{{ $submission->statusLabel() }}</span></td>
        <td>{{ $reviewer?->name ?? ($submission->reviewer_id ? '#'.$submission->reviewer_id : '—') }}</td>
        <td>{{ $submission->reviewed_at?->format('M j, Y') ?? '—' }}</td>
        <td>{{ \Illuminate\Support\Str::limit($submission->review_notes ?? '—', 60) }}</td>
        <td class="text-center">
            <a class="btn btn-primary shadow btn-xs sharp" href="{{ route('admin.appmanager.submissions.view', $submission->id) }}" title="{{ __('appmanager::appmanager.view') }}"><i class="icon-eye"></i></a>
        </td>
    </tr>
@empty
    <tr>
        <td colspan="10" class="text-center text-muted py-4">{{ __('appmanager::appmanager.no_submissions_found') }}</td>
    </tr>
@endforelse