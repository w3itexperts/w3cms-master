@forelse ($reviews as $review)
    <tr>
        <td>{{ $reviews->firstItem() + $loop->index }}</td>
        <td>
            @if ($review->w3app)
                <div class="w3c-name">{{ $review->w3app->title }}</div>
                <div class="text-muted small">{{ $review->w3app->code }}</div>
            @else
                —
            @endif
        </td>
        <td>
            <span class="w3rr-rating-stars" aria-label="{{ $review->rating }} stars">
                @for ($i = 1; $i <= 5; $i++)
                    <i class="fa-solid fa-star{{ $i <= $review->rating ? '' : ' text-muted opacity-25' }}"></i>
                @endfor
            </span>
        </td>
        <td>{{ $review->title ?? '—' }}</td>
        <td>{{ \Illuminate\Support\Str::limit($review->review ?? '—', 80) }}</td>
        <td>#{{ $review->user_id }}</td>
        <td><span class="badge {{ $review->statusBadgeClass() }}">{{ $review->statusLabel() }}</span></td>
        <td>{{ $review->created_at?->format('M j, Y') ?? '—' }}</td>
        <td class="text-center">
            <form method="post" action="{{ route('admin.appmanager.reviews.update', $review->id) }}" class="d-inline-flex gap-1 align-items-center">
                @csrf
                <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                    @foreach (config('appmanager.user_review_status', []) as $code => $label)
                        <option value="{{ $code }}" @selected((int) $review->status === (int) $code)>{{ $label }}</option>
                    @endforeach
                </select>
            </form>
            <a href="{{ route('admin.appmanager.reviews.destroy', $review->id) }}" class="btn btn-danger shadow btn-xs sharp deleteRecord ms-1" title="{{ __('appmanager::appmanager.delete') }}" data-alert_text="{{ __('appmanager::appmanager.confirm_delete_review') }}"><i class="icon-trash-2"></i></a>
        </td>
    </tr>
@empty
    <tr>
        <td colspan="9" class="text-center text-muted py-4">{{ __('appmanager::appmanager.no_reviews_found') }}</td>
    </tr>
@endforelse