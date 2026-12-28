<div class="card w3apps-list-card">
    <div class="card-header">
        <h4 class="card-title" id="w3auTableTitle">{{ __('appmanager::appmanager.title_authors') }} ({{ $authors->total() }})</h4>
        <button type="button" class="btn btn-primary w3au-add" id="w3auAdd"><i class="fa-solid fa-plus"></i> Add Author</button>
    </div>
    <div class="card-body">
        <div class="table-responsive-md">
            <table class="table table-responsive-md mb-0 w3apps-table">
                <thead>
                    <tr>
                        <th><input type="checkbox" class="form-check-input" id="w3auSelectAll" aria-label="Select all"></th>
                        <th><strong>#</strong></th>
                        <th><strong>Author</strong></th>
                        <th><strong>Type</strong></th>
                        <th><strong>Company / Organization</strong></th>
                        <th><strong>W3Apps</strong></th>
                        <th><strong>Downloads</strong></th>
                        <th><strong>Rating</strong></th>
                        <th><strong>Status</strong></th>
                        <th><strong>Joined On</strong></th>
                        <th class="text-center"><strong>Actions</strong></th>
                    </tr>
                </thead>
                <tbody id="w3auBody">
                    @include('appmanager::admin.authors.partials.table_rows')
                </tbody>
            </table>
        </div>
    </div>
    <div class="card-footer w3dl-table-footer py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span class="small text-muted">{{ __('appmanager::appmanager.pagination_summary', ['from' => $authors->firstItem() ?? 0, 'to' => $authors->lastItem() ?? 0, 'total' => $authors->total()]) }}</span>
        {{ $authors->onEachSide(1)->links() }}
    </div>
</div>
