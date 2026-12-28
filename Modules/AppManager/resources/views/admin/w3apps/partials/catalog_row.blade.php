@php
    $depth = $depth ?? 0;
    $rootId = $rootId ?? $w3app->id;
    $childApps = ! empty($isTree) ? ($childrenByParent[$w3app->id] ?? collect()) : collect();
    $childTarget = '.w3c-children-'.$rootId;
@endphp
<tr @class(['collapse table-active w3c-children-'.$rootId => $depth > 0])>
    <td class="text-nowrap">
        @if ($depth > 0)
            <span class="text-muted {{ $depth > 1 ? 'ps-5' : 'ps-4' }}">&#9492; {{ $sno }}</span>
        @else
            @if (! empty($isTree))
                <button type="button" @class(['btn btn-outline-primary btn-xs sharp rounded-circle me-2 collapsed w3c-toggle', 'invisible' => $childApps->isEmpty()]) data-bs-toggle="collapse" data-bs-target="{{ $childTarget }}" aria-expanded="false" title="{{ __('appmanager::appmanager.toggle_child_apps') }}"><i class="icon-plus"></i><i class="icon-minus"></i></button>
            @endif
            {{ $sno }}
        @endif
    </td>
    <td>
        @php $thumb = $w3app->fileUrl($w3app->icon) ?: $w3app->coverUrl(); @endphp
        @if ($thumb)
            <img src="{{ $thumb }}" alt="{{ $w3app->title }}" width="54" height="40">
        @else
            <span class="text-muted">—</span>
        @endif
    </td>
    <td>
        <div class="w3c-name">{{ $w3app->title }}</div>
        @if ($depth > 0)
            <small class="text-muted d-block">{{ __('appmanager::appmanager.child_of', ['title' => $parentTitle ?? '']) }}</small>
        @elseif ($childApps->isNotEmpty())
            <a class="badge badge-sm light badge-primary collapsed" role="button" data-bs-toggle="collapse" data-bs-target="{{ $childTarget }}" aria-expanded="false">{{ trans_choice('appmanager::appmanager.child_apps_count', $childApps->count(), ['count' => $childApps->count()]) }}</a>
        @endif
        @if ($w3app->documentation_link)
            <a class="badge bg-primary w3c-doc" href="{{ $w3app->documentation_link }}" target="_blank" rel="noopener">{{ __('appmanager::appmanager.documentation') }}</a>
        @endif
    </td>
    <td><span class="badge {{ $w3app->typeBadgeClass() }}">{{ $w3app->typeLabel() }}</span></td>
    <td>
        @if ($w3app->author)
            <div class="w3c-aname">{{ $w3app->author->name }}</div>
            <div class="w3c-amail">({{ $w3app->author->email }})</div>
        @else
            —
        @endif
    </td>
    <td>{{ number_format($w3app->downloads_count) }}</td>
    <td><span class="badge {{ $w3app->statusBadgeClass() }}">{{ $w3app->statusLabel() }}</span></td>
    <td><span class="badge {{ $w3app->developmentStatusBadgeClass() }}">{{ $w3app->developmentStatusLabel() }}</span></td>
    <td>{{ $w3app->launching_date?->format('M j, Y') ?? '—' }}</td>
    <td class="text-center">
        <a class="btn btn-primary shadow btn-xs sharp me-1" href="{{ route('admin.appmanager.w3apps.edit', $w3app->id) }}" title="{{ __('appmanager::appmanager.edit') }}"><i class="icon-pencil"></i></a>
        <a class="btn btn-warning shadow btn-xs sharp me-1" href="{{ route('admin.appmanager.w3apps.view', $w3app->id) }}" title="{{ __('appmanager::appmanager.view') }}"><i class="icon-eye"></i></a>
        <a class="btn btn-danger shadow btn-xs sharp deleteRecord" href="{{ route('admin.appmanager.w3apps.destroy', $w3app->id) }}" title="{{ __('appmanager::appmanager.delete') }}" data-alert_text="{{ __('appmanager::appmanager.confirm_delete_w3app') }}"><i class="icon-trash-2"></i></a>
    </td>
</tr>
@foreach ($childApps as $childApp)
    @include('appmanager::admin.w3apps.partials.catalog_row', [
        'w3app' => $childApp,
        'sno' => $sno.'.'.$loop->iteration,
        'depth' => $depth + 1,
        'rootId' => $rootId,
        'parentTitle' => $w3app->title,
    ])
@endforeach
