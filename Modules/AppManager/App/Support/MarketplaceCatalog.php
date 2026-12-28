<?php

namespace Modules\AppManager\App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Modules\AppManager\App\Models\W3app;

class MarketplaceCatalog
{
    /**
     * @param  list<string>  $types
     */
    public static function storefrontQuery(array $types): Builder
    {
        return W3app::query()
            ->where('status', 'L')
            ->whereIn('type', $types)
            ->whereHas('versions', function ($q) {
                $q->where('release_status', 1)
                    ->whereNotNull('package_file')
                    ->where('package_file', '!=', '');
            })
            ->with([
                'author',
                'parent',
                'publishedVersion',
                'screenshotFilesForStorefront',
                'dependencies.dependencyW3app',
            ])
            ->withCount('downloads')
            ->withCount('likes')
            ->withCount(['userReviews as user_reviews_count' => fn ($q) => $q->where('status', 1)])
            ->withAvg(['userReviews' => fn ($q) => $q->where('status', 1)], 'rating');
    }

  /**
     * @param  list<string>  $types
     */
    public static function applySearch(Builder $query, Request $request): void
    {
        $search = $request->input('search_apps');
        if (! $search || $search === 'all_theme') {
            return;
        }

        $term = (string) $search;
        $query->where(function ($inner) use ($term) {
            $inner->where('title', 'like', "%{$term}%")
                ->orWhere('keywords', 'like', "%{$term}%")
                ->orWhere('feature_tags', 'like', "%{$term}%");
        });
    }
}