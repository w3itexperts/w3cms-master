@forelse ($presets as $preset)
    @php
        $w3app = $preset->w3app;
        $author = $w3app?->author;
        $thumb = $preset->preview_image
            ? \Modules\AppManager\App\Support\W3appStorage::url($preset->preview_image)
            : ($w3app?->coverUrl() ?: asset('modules/appmanager/images/w3apps/business-core.png'));
        $typeClass = $w3app?->type === 'A' ? 'w3tp-type--admin' : 'w3tp-type--theme';
    @endphp
    <tr data-preset-id="{{ $preset->id }}"
        data-w3app-id="{{ $preset->w3app_id }}"
        data-title="{{ $preset->title }}"
        data-sort-order="{{ $preset->sort_order }}"
        data-status="{{ $preset->status }}"
        data-demo="{{ $preset->demo_link }}"
        data-preview-image="{{ $preset->preview_image }}"
        data-has-xml="{{ $preset->preset_data_xml ? '1' : '0' }}">
        <td>{{ $presets->firstItem() + $loop->index }}</td>
        <td><span class="w3tp-preview"><img src="{{ $thumb }}" width="56" height="40" alt=""></span></td>
        <td class="w3tp-title-cell">
            <div class="fw-semibold">{{ $preset->title }}</div>
        </td>
        <td>
            @if ($w3app)
                <span class="fw-semibold">{{ $w3app->title }}</span> <span class="text-muted">({{ $w3app->slug }})</span>
            @else
                —
            @endif
        </td>
        <td>
            @if ($w3app)
                <span class="badge w3tp-type {{ $typeClass }}">{{ $w3app->typeLabel() }}</span>
            @else
                —
            @endif
        </td>
        <td>
            @if ($author)
                <div class="fw-semibold">{{ $author->name }}</div>
                <div class="small text-muted">{{ $author->email }}</div>
            @else
                —
            @endif
        </td>
        <td>
            @if ($preset->demo_link)
                <a class="w3tp-demo" href="{{ $preset->demo_link }}" target="_blank" rel="noopener"><i class="fa-solid fa-arrow-up-right-from-square"></i> View Demo</a>
            @else
                —
            @endif
        </td>
        <td>
            @if ($preset->status === 'active')
                <span class="badge bg-success-subtle text-success">Active</span>
            @else
                <span class="badge bg-warning-subtle text-warning">Inactive</span>
            @endif
        </td>
        <td class="text-center text-nowrap">
            <button type="button" class="btn btn-primary shadow btn-xs sharp me-1 w3tp-edit" title="{{ __('appmanager::appmanager.edit') }}" data-bs-toggle="offcanvas" data-bs-target="#w3tpDrawer" aria-controls="w3tpDrawer"><i class="icon-pencil"></i></button>
            <a href="{{ route('admin.appmanager.theme_presets.destroy', $preset->id) }}" class="btn btn-danger shadow btn-xs sharp deleteRecord" title="{{ __('appmanager::appmanager.delete') }}" data-alert_text="{{ __('appmanager::appmanager.confirm_delete_preset') }}"><i class="icon-trash-2"></i></a>
        </td>
    </tr>
@empty
    <tr>
        <td colspan="9" class="text-center text-muted py-4">{{ __('appmanager::appmanager.no_presets_found') }}</td>
    </tr>
@endforelse