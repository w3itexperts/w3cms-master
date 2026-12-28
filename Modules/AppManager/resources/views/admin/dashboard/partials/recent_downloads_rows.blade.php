@forelse ($recentDownloads as $download)
    <tr>
        <td>{{ $download->downloaded_at?->format('M j, Y g:i A') ?? '—' }}</td>
        <td>{{ $download->w3app?->title ?? '—' }}</td>
        <td>{{ $download->user_id ?? '—' }}</td>
        <td>—</td>
    </tr>
@empty
    <tr><td colspan="4" class="text-center text-muted py-2">No recent downloads.</td></tr>
@endforelse