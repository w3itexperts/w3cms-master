@forelse ($topDownloaded as $w3app)
    @php $pct = round(100 * (int) $w3app->downloads_count / (int) $topDownloadMax); @endphp
    <tr>
        <td class="w3dash-topdl-rank text-muted">{{ $loop->iteration }}</td>
        <td class="w3dash-topdl-col-thumb"><img class="w3dash-topdl-thumb" src="{{ $w3app->previewUrl() }}" alt="{{ $w3app->title }}"></td>
        <td class="w3dash-topdl-col-app">
            <span class="w3dash-topdl-name">{{ $w3app->title }}</span>
            <span class="badge {{ $w3app->typeBadgeClass() }}">{{ $w3app->typeLabel() }}</span>
        </td>
        <td class="w3dash-topdl-col-bar">
            <div class="d-flex align-items-center gap-2 w3dash-topdl-meter">
                <div class="progress w3dash-topdl-progress mb-0"><div class="progress-bar" style="width:{{ $pct }}%"></div></div>
                <span class="w3dash-topdl-count">{{ number_format($w3app->downloads_count) }}</span>
            </div>
        </td>
    </tr>
@empty
    <tr><td colspan="4" class="text-center text-muted py-3">No download data yet.</td></tr>
@endforelse