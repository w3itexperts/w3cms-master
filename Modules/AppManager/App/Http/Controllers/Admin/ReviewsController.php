<?php

namespace Modules\AppManager\App\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\AppManager\App\Models\W3appUserReview;

class ReviewsController extends AdminController
{
    public function index(Request $request)
    {
        $page_title = __('appmanager::appmanager.title_ratings_reviews');
        $page_tagline = __('appmanager::appmanager.tagline_ratings_reviews');
        $breadcrumb_active = __('appmanager::appmanager.breadcrumb_ratings_reviews');

        $reviews = W3appUserReview::query()
            ->with('w3app')
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = $request->input('q');
                $q->where(function ($inner) use ($term) {
                    $inner->where('title', 'like', '%'.$term.'%')
                        ->orWhere('review', 'like', '%'.$term.'%')
                        ->orWhereHas('w3app', fn ($w) => $w->where('title', 'like', '%'.$term.'%'));
                });
            })
            ->when($request->filled('rating'), function ($q) use ($request) {
                $q->where('rating', $request->integer('rating'));
            })
            ->when($request->filled('status'), function ($q) use ($request) {
                $q->where('status', $request->integer('status'));
            })
            ->when($request->filled('from'), function ($q) use ($request) {
                $q->whereDate('created_at', '>=', $request->input('from'));
            })
            ->when($request->filled('to'), function ($q) use ($request) {
                $q->whereDate('created_at', '<=', $request->input('to'));
            })
            ->orderByDesc('id')
            ->paginate(config('Reading.nodes_per_page', 15))
            ->withQueryString();

        $stats = [
            'total' => W3appUserReview::query()->count(),
            'approved' => W3appUserReview::query()->where('status', 1)->count(),
            'pending' => W3appUserReview::query()->where('status', 2)->count(),
            'rejected' => W3appUserReview::query()->where('status', 3)->count(),
            'hidden' => W3appUserReview::query()->where('status', 4)->count(),
            'avg_rating' => number_format((float) W3appUserReview::query()->avg('rating'), 1),
        ];

        return view('appmanager::admin.reviews.index', compact(
            'page_title',
            'page_tagline',
            'breadcrumb_active',
            'reviews',
            'stats',
        ));
    }

    public function update(Request $request, $id): RedirectResponse
    {
        $review = W3appUserReview::query()->findOrFail($id);
        $request->validate(['status' => 'required|integer|between:1,4']);
        $review->update(['status' => (int) $request->input('status')]);

        return redirect()->back()->with('success', __('appmanager::appmanager.flash_review_updated'));
    }

    public function destroy(Request $request, $id): RedirectResponse
    {
        W3appUserReview::query()->findOrFail($id)->delete();

        return redirect()->back()->with('success', __('appmanager::appmanager.flash_review_deleted'));
    }
}