@forelse ($topRated as $w3app)
    <tr>
        <td>{{ $loop->iteration }}</td>
        <td><div class="d-flex align-items-center gap-2"><img class="w3dash-rated-thumb" src="{{ $w3app->previewUrl() }}" alt=""> {{ $w3app->title }}</div></td>
        <td><span class="badge {{ $w3app->typeBadgeClass() }}">{{ $w3app->typeLabel() }}</span></td>
        <td>{{ number_format((float) $w3app->user_reviews_avg_rating, 1) }} ★</td>
        <td>{{ $w3app->user_reviews_count }}</td>
    </tr>
@empty
    <tr><td colspan="5" class="text-muted text-center py-2">No rated W3Apps yet.</td></tr>
@endforelse