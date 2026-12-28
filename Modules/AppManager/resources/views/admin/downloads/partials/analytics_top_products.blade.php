@php
    $typeBadges = config('appmanager.w3app_type_badges', []);
    $typeLabels = config('appmanager.w3app_types', []);
@endphp
@forelse ($topProducts as $index => $row)
    @php
        $w3app = $row->w3app;
        $thumb = $w3app?->previewUrl() ?: asset('modules/appmanager/images/w3apps/business-core.png');
        $type = $w3app?->type;
        $badge = $type ? ($typeBadges[$type] ?? 'bg-secondary-subtle text-secondary') : '';
        $typeLabel = $type ? ($typeLabels[$type] ?? $type) : '—';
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
        <td>
            @if ($w3app && $type)
                <span class="badge {{ $badge }}">{{ $typeLabel }}</span>
            @else
                —
            @endif
        </td>
        <td>{{ number_format($row->download_count) }}</td>
        <td>
            @if ($row->growth_pct !== null)
                @if ($row->growth_pct >= 0)
                    <span class="text-success fw-semibold">↑ +{{ $row->growth_pct }}%</span>
                @else
                    <span class="text-danger fw-semibold">↓ {{ $row->growth_pct }}%</span>
                @endif
            @else
                <span class="text-muted">—</span>
            @endif
        </td>
    </tr>
@empty
    <tr>
        <td colspan="6" class="text-center text-muted py-4">{{ __('appmanager::appmanager.no_downloads_found') }}</td>
    </tr>
@endforelse