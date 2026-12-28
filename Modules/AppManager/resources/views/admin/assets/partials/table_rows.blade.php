@forelse ($assets as $asset)
    @php
        $w3app = $asset->w3app;
        $version = $asset->relationLoaded('version') ? $asset->version : null;
        $file = $asset->file ?? '';
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        $isImage = in_array($ext, ['png', 'jpg', 'jpeg', 'gif', 'webp', 'svg'], true);
    @endphp
    <tr>
        <td>{{ $assets->firstItem() + $loop->index }}</td>
        <td>
            @if ($isImage && $file)
                <img src="{{ \Modules\AppManager\App\Support\W3appStorage::url($file) }}" width="44" height="36" alt="">
            @elseif (str_contains($ext, 'pdf') || $ext === 'pdf')
                <i class="icon-doc fs-4 text-danger"></i>
            @elseif (in_array($ext, ['zip', 'rar'], true))
                <i class="fa-solid fa-file-zipper fs-4 text-primary"></i>
            @else
                <i class="fa-solid fa-file fs-4 text-muted"></i>
            @endif
        </td>
        <td>{{ $asset->title }}</td>
        <td>
            <span class="badge {{ $asset->typeBadgeClass() }}">{{ $asset->typeLabel() }}</span>
        </td>
        <td>{{ $w3app?->title ?? '—' }}</td>
        <td>{{ $version?->version ?? '—' }}</td>
        <td>{{ $asset->size ? \Modules\AppManager\App\Models\W3app::humanFileSize((int) $asset->size) : '—' }}</td>
        <td>
            @if ($asset->created_at)
                {{ $asset->created_at->format('M j, Y') }} {{ $asset->created_at->format('g:i A') }}
            @else
                —
            @endif
        </td>
        <td class="text-center">
            <button type="button" class="btn btn-primary shadow btn-xs sharp me-1 w3asset-edit"
                data-bs-toggle="offcanvas"
                data-bs-target="#w3appsAssetDrawer"
                data-asset-id="{{ $asset->id }}"
                data-title="{{ $asset->title }}"
                data-detail="{{ $asset->detail }}"
                data-type="{{ $asset->type }}"
                data-w3app-id="{{ $asset->w3app_id }}"
                data-w3app-version-id="{{ $asset->w3app_version_id }}"
                title="{{ __('appmanager::appmanager.edit') }}"><i class="icon-pencil"></i></button>
            <a href="{{ route('admin.appmanager.assets.destroy', $asset->id) }}"
                class="btn btn-danger shadow btn-xs sharp deleteRecord"
                title="{{ __('appmanager::appmanager.delete') }}"
                data-alert_text="{{ __('appmanager::appmanager.confirm_delete_asset') }}"><i class="icon-trash-2"></i></a>
        </td>
    </tr>
@empty
    <tr>
        <td colspan="9" class="text-center text-muted py-4">{{ __('appmanager::appmanager.no_assets_found') }}</td>
    </tr>
@endforelse