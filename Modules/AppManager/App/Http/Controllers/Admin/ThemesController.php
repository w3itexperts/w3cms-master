<?php

namespace Modules\AppManager\App\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Modules\AppManager\App\Models\W3app;
use Modules\AppManager\App\Models\W3appAuthor;

class ThemesController extends AdminController
{
    public function index(Request $request)
    {
        $page_title = __('appmanager::appmanager.title_website_themes');
        $page_tagline = __('appmanager::appmanager.tagline_themes');
        $listTitle = __('appmanager::appmanager.title_website_themes');

        $perPage = (int) $request->input('per_page', 8);
        if (! in_array($perPage, [8, 16, 24, 48], true)) {
            $perPage = 8;
        }

        $w3appsQuery = W3app::query()
            ->catalog($request)
            ->with(['author', 'latestVersion', 'categories'])
            ->withCount(['downloads', 'userReviews'])
            ->withAvg('userReviews', 'rating')
            ->when($request->has('type'), function ($q) use ($request) {
                if (filled($request->input('type'))) {
                    $q->where('type', $request->input('type'));
                } else {
                    $q->whereIn('type', ['T', 'A']);
                }
            }, fn ($q) => $q->where('type', 'T'))
            ->when($request->filled('is_featured'), function ($q) use ($request) {
                $q->where('is_featured', $request->boolean('is_featured'));
            });

        $sort = $request->input('sort', 'latest');
        $w3appsQuery->reorder();
        match ($sort) {
            'oldest' => $w3appsQuery->orderBy('w3apps.id'),
            'downloads' => $w3appsQuery->orderByDesc('downloads_count'),
            'rating' => $w3appsQuery->orderByDesc('user_reviews_avg_rating'),
            default => $w3appsQuery->orderByDesc('w3apps.id'),
        };

        $w3apps = $w3appsQuery
            ->paginate($perPage)
            ->withQueryString();

        $authors = W3appAuthor::query()->orderBy('name')->get(['id', 'name', 'email']);

        return view('appmanager::admin.w3apps.themes', compact(
            'page_title',
            'page_tagline',
            'listTitle',
            'w3apps',
            'authors',
            'perPage',
        ));
    }
}
