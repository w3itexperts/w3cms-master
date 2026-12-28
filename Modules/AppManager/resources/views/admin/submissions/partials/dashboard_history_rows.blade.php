@forelse ($recentDecisions as $submission)
    @php $w3app = $submission->w3app; @endphp
    <tr>
        <td>{{ $loop->iteration }}</td>
        <td>
            <div class="d-flex align-items-center gap-2">
                <span class="w3c-name">{{ $w3app?->title ?? '—' }}</span>
            </div>
        </td>
        <td>{{ $submission->version?->version ?? '—' }}</td>
        <td><span class="badge {{ $submission->statusBadgeClass() }}">{{ $submission->statusLabel() }}</span></td>
        <td>{{ $submission->reviewed_at?->format('M j, Y') ?? '—' }}</td>
        <td class="text-center">
            <a class="btn btn-primary shadow btn-xs sharp" href="{{ route('admin.appmanager.submissions.view', $submission->id) }}" title="{{ __('appmanager::appmanager.view') }}"><i class="icon-eye"></i></a>
        </td>
    </tr>
@empty
    <tr>
        <td colspan="6" class="text-center text-muted py-4">{{ __('appmanager::appmanager.no_submissions_found') }}</td>
    </tr>
@endforelse