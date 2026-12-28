<div class="card">
    <div class="card-header">
        <h4 class="card-title">{{ __('appmanager::appmanager.title_categories') }} ({{ $categories->total() }})</h4>
                                            <button type="button" class="btn btn-primary w3cat-add" data-bs-toggle="offcanvas" data-bs-target="#w3appsCategoryDrawer" aria-controls="w3appsCategoryDrawer"><i class="icon-plus"></i> Add Category</button>

    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-responsive-lg mb-0 w3cat-tree-table align-middle">
                <thead>
                    <tr>
                        <th><strong>Category / Title</strong></th>
                        <th><strong>Code</strong></th>
                        <th><strong>Slug</strong></th>
                        <th><strong>Category Scope</strong></th>
                        <th class="text-center"><strong>Sort Order</strong></th>
                        <th><strong>Status</strong></th>
                        <th class="text-center"><strong>Actions</strong></th>
                    </tr>
                </thead>
                <tbody id="w3catTreeBody">
                    @include('appmanager::admin.categories.partials.tree_rows', [
                        'depthById' => $depthById,
                        'parentIdsWithChildren' => $parentIdsWithChildren,
                    ])
                </tbody>
            </table>
        </div>
    </div>
    <div class="card-footer w3dl-table-footer py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span class="small text-muted">{{ __('appmanager::appmanager.pagination_summary', ['from' => $categories->firstItem() ?? 0, 'to' => $categories->lastItem() ?? 0, 'total' => $categories->total()]) }}</span>
        {{ $categories->onEachSide(1)->links() }}
    </div>
</div>
