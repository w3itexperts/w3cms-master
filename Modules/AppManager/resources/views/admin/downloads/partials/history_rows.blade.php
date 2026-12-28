@forelse ($downloads as $download)
    <tr>
        <td>{{ $downloads->firstItem() + $loop->index }}</td>
        <td>
            @if ($download->w3app)
                <div class="w3c-name">{{ $download->w3app->title }}</div>
                <div class="text-muted small">{{ $download->w3app->code }}</div>
            @else
                —
            @endif
        </td>
        <td>{{ $download->version?->version ?? '—' }}</td>
        <td>{{ $download->download_type }}</td>
        <td>{{ $download->user_id ? '#'.$download->user_id : 'Guest' }}</td>
        <td>{{ $download->domain ?? '—' }}</td>
        <td>{{ $download->ip_address ?? '—' }}</td>
        <td>{{ $download->downloaded_at?->format('M j, Y g:i A') ?? '—' }}</td>
        <td class="text-center">
            @if ($download->w3app)
                <a class="btn btn-primary shadow btn-xs sharp" href="{{ route('admin.appmanager.w3apps.view', $download->w3app_id) }}" title="{{ __('appmanager::appmanager.view') }}"><i class="icon-eye"></i></a>
            @endif
        </td>
    </tr>
@empty
    <tr>
        <td colspan="9" class="text-center text-muted py-4">{{ __('appmanager::appmanager.no_downloads_found') }}</td>
    </tr>
@endforelse