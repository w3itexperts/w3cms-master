<div class="col-xl-3 col-md-6">
    <div class="card h-100 mb-0 w3au-kpi-card">
        <div class="card-body w3au-kpi-body">
            <div class="w3au-kpi-inner">
                <span class="w3au-kpi-ico w3au-kpi-ico--info" aria-hidden="true"><i class="fa-solid fa-user-group"></i></span>
                <div>
                    <p class="w3au-kpi-value" id="w3auKpiTotal">{{ $stats['total'] ?? 0 }}</p>
                    <p class="w3au-kpi-label">Total Authors</p>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="col-xl-3 col-md-6">
    <div class="card h-100 mb-0 w3au-kpi-card">
        <div class="card-body w3au-kpi-body">
            <div class="w3au-kpi-inner">
                <span class="w3au-kpi-ico w3au-kpi-ico--success" aria-hidden="true"><i class="fa-solid fa-user"></i></span>
                <div>
                    <p class="w3au-kpi-value" id="w3auKpiActive">{{ $stats['active'] ?? 0 }}</p>
                    <p class="w3au-kpi-label">Active Authors</p>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="col-xl-3 col-md-6">
    <div class="card h-100 mb-0 w3au-kpi-card">
        <div class="card-body w3au-kpi-body">
            <div class="w3au-kpi-inner">
                <span class="w3au-kpi-ico w3au-kpi-ico--warning" aria-hidden="true"><i class="fa-solid fa-user"></i></span>
                <div>
                    <p class="w3au-kpi-value" id="w3auKpiInactive">{{ $stats['inactive'] ?? 0 }}</p>
                    <p class="w3au-kpi-label">Inactive Authors</p>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="col-xl-3 col-md-6">
    <div class="card h-100 mb-0 w3au-kpi-card">
        <div class="card-body w3au-kpi-body">
            <div class="w3au-kpi-inner">
                <span class="w3au-kpi-ico w3au-kpi-ico--apps" aria-hidden="true"><i class="fa-solid fa-cube"></i></span>
                <div>
                    <p class="w3au-kpi-value">{{ $stats['w3apps'] ?? 0 }}</p>
                    <p class="w3au-kpi-label">Total W3Apps</p>
                    <p class="w3au-kpi-note">by these authors</p>
                </div>
            </div>
        </div>
    </div>
</div>
