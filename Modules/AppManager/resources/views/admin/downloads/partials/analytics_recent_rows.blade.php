@forelse ($recentDownloads as $index => $download)
    @php
        $w3app = $download->w3app;
        $thumb = $w3app?->previewUrl() ?: asset('modules/appmanager/images/w3apps/business-core.png');
    @endphp
    <tr>
        <td>{{ $index + 1 }}</td>
        <td class="w3c-preview">
            @if ($w3app)
                <img src="{{ $thumb }}" alt="{{ $w3app->title }}" width="54" height="40">
            @else
                —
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
        <td>{{ $download->version?->version ?? '—' }}</td>
        <td>{{ $download->domain ?? ($download->user_id ? '#'.$download->user_id : 'Guest') }}</td>
        <td>{{ $download->ip_address ?? '—' }}</td>
        <td>{{ $download->downloaded_at?->format('M j, Y, g:i A') ?? '—' }}</td>
    </tr>
@empty
    <tr>
        <td colspan="7" class="text-center text-muted py-4">{{ __('appmanager::appmanager.no_downloads_found') }}</td>
    </tr>
@endforelse