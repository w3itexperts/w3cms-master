@php
    $depthById = $depthById ?? [];
    $parentIdsWithChildren = $parentIdsWithChildren ?? [];
    $scopeLabels = config('appmanager.category_scope', []);
@endphp
@forelse ($categories as $category)
    @php
        $depth = (int) ($depthById[$category->id] ?? 0);
        $hasChildren = in_array((int) $category->id, array_map('intval', $parentIdsWithChildren), true);
        $scopeLabel = $scopeLabels[$category->category_scope] ?? $category->category_scope ?? '—';
        $isActive = $category->status === 'active';
        $iconUrl = $category->icon
            ? \Modules\AppManager\App\Support\W3appStorage::url($category->icon)
            : null;
    @endphp
    <tr class="w3cat-tree-row {{ $hasChildren ? 'w3cat-tree-row--parent' : 'w3cat-tree-row--child' }}"
        data-cat-id="{{ $category->id }}"
        data-depth="{{ $depth }}"
        @if ($category->parent_id) data-parent-id="{{ $category->parent_id }}" @endif
        data-tree-expanded="true">
        <td class="w3cat-tree-title-cell">
            <div class="w3cat-tree-title-inner" data-depth="{{ $depth }}">
                @if ($hasChildren)
                    <button type="button" class="w3tree-toggle" data-tree-toggle aria-expanded="true" aria-label="Toggle {{ $category->title }}"><i class="icon-arrow-down"></i></button>
                @endif
                @if ($iconUrl)
                    <img src="{{ $iconUrl }}" alt="" class="w3cat-tree-icon" width="18" height="18">
                @else
                    <i class="icon-folder text-primary"></i>
                @endif
                <span class="{{ $depth === 0 ? 'fw-semibold' : '' }}">{{ $category->title }}</span>
            </div>
        </td>
        <td>{{ $category->code }}</td>
        <td>{{ $category->slug }}</td>
        <td><span class="badge bg-primary-subtle text-primary">{{ $scopeLabel }}</span></td>
        <td class="text-center">{{ $category->sort_order }}</td>
        <td>
            @if ($isActive)
                <span class="badge bg-success-subtle text-success">Active</span>
            @else
                <span class="badge bg-danger-subtle text-danger">Inactive</span>
            @endif
        </td>
        <td class="text-center">
            <button type="button"
                class="btn btn-primary shadow btn-xs sharp me-1 w3cat-edit"
                data-bs-toggle="offcanvas"
                data-bs-target="#w3appsCategoryDrawer"
                data-category-id="{{ $category->id }}"
                data-parent-id="{{ $category->parent_id }}"
                data-code="{{ $category->code }}"
                data-title="{{ $category->title }}"
                data-slug="{{ $category->slug }}"
                data-scope="{{ $category->category_scope }}"
                data-sort-order="{{ $category->sort_order }}"
                data-status="{{ $category->status }}"
                data-description="{{ $category->description }}"
                data-icon="{{ $category->icon }}"
                data-icon-url="{{ $iconUrl }}"
                title="{{ __('appmanager::appmanager.edit') }}"><i class="icon-pencil"></i></button>
            <a class="btn btn-danger shadow btn-xs sharp w3cat-delete"
                href="{{ route('admin.appmanager.categories.destroy', $category->id) }}"
                title="{{ __('appmanager::appmanager.delete') }}"
                data-alert_text="{{ __('appmanager::appmanager.confirm_delete_category') }}"><i class="icon-trash-2"></i></a>
        </td>
    </tr>
@empty
    <tr>
        <td colspan="7" class="text-center text-muted py-4">{{ __('appmanager::appmanager.no_categories_found') }}</td>
    </tr>
@endforelse