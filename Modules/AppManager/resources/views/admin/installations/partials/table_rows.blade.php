@forelse ($installations as $installation)
    @php $w3app = $installation->w3app; @endphp
    <tr>
        <td>{{ $installations->firstItem() + $loop->index }}</td>
        <td>
            @if ($w3app)
                <div class="w3c-name">{{ $w3app->title }}</div>
                <div class="text-muted small">{{ $w3app->code }}</div>
            @else
                —
            @endif
        </td>
        <td>{{ $installation->domain ?? '—' }}</td>
        <td>
            @if ($w3app)
                <span class="badge {{ $w3app->typeBadgeClass() }}">{{ $w3app->typeLabel() }}</span>
            @else
                —
            @endif
        </td>
        <td>{{ $installation->version?->version ?? '—' }}</td>
        <td><span class="badge {{ $installation->statusBadgeClass() }}">{{ $installation->statusLabel() }}</span></td>
        <td>{{ $installation->installed_at?->format('M j, Y') ?? 'Unknown' }}</td>
        <td>{{ $installation->last_checked_at?->format('M j, Y g:i A') ?? '—' }}</td>
        <td class="text-center">
            @if ($w3app)
                <a class="btn btn-primary shadow btn-xs sharp" href="{{ route('admin.appmanager.w3apps.view', $w3app->id) }}" title="{{ __('appmanager::appmanager.view') }}"><i class="icon-eye"></i></a>
            @endif
        </td>
    </tr>
@empty
    <tr>
        <td colspan="9" class="text-center text-muted py-4">{{ __('appmanager::appmanager.no_installations_found') }}</td>
    </tr>
@endforelse