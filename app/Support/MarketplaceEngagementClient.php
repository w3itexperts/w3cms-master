<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Modules\AppManager\App\Http\Controllers\MarketplaceEngagementController;

/**
 * Read-only marketplace engagement data for external Core installs.
 * Writes (likes/reviews) happen on the central W3CMS.in site only.
 */
class MarketplaceEngagementClient
{
    public static function apiRoot(): string
    {
        return preg_replace('#/modules$#', '', rtrim((string) config('constants.modules_api'), '/'));
    }

    public static function isInternalProvider(): bool
    {
        if (filter_var(env('MARKETPLACE_ENGAGEMENT_INTERNAL', false), FILTER_VALIDATE_BOOLEAN)) {
            return true;
        }

        $apiHost = parse_url((string) config('constants.modules_api'), PHP_URL_HOST);
        $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);

        if (! $apiHost || ! $appHost) {
            return false;
        }

        return strcasecmp((string) $apiHost, (string) $appHost) === 0;
    }

    /**
     * @return array<string, mixed>
     */
    public static function packageLikeStatus(string $slug): array
    {
        return self::dispatchGet('packageLikeStatus', '/api/package_like', ['slug' => $slug]);
    }

    /**
     * @return array<string, mixed>
     */
    public static function packageRatingStats(string $slug): array
    {
        return self::dispatchGet('packageRatingStats', '/api/package_rating_stats', ['slug' => $slug]);
    }

    /**
     * @return array<string, mixed>
     */
    public static function packageReviews(string $slug, int $page = 1): array
    {
        return self::dispatchGet('packageReviews', '/api/package_reviews', [
            'slug' => $slug,
            'page' => max(1, $page),
        ]);
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    private static function dispatchGet(string $action, string $path, array $query): array
    {
        if (self::isInternalProvider() && class_exists(MarketplaceEngagementController::class)) {
            return self::dispatchInternalGet($action, $query);
        }

        return self::dispatchHttpGet($path, $query);
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    private static function dispatchInternalGet(string $action, array $query): array
    {
        $request = Request::create('/api/api/'.$action, 'GET', $query);
        $request->headers->set('Accept', 'application/json');

        try {
            /** @var MarketplaceEngagementController $controller */
            $controller = app(MarketplaceEngagementController::class);
            $response = match ($action) {
                'packageLikeStatus' => $controller->packageLikeStatus($request),
                'packageRatingStats' => $controller->packageRatingStats($request),
                'packageReviews' => $controller->packageReviews($request),
                default => null,
            };

            if ($response === null) {
                return ['success' => false, 'message' => 'Unknown marketplace action.'];
            }

            $data = $response->getData(true);

            return is_array($data) ? $data : ['success' => false, 'message' => 'Invalid marketplace response.'];
        } catch (\Throwable $e) {
            Log::warning('Internal marketplace engagement call failed.', [
                'action' => $action,
                'error' => $e->getMessage(),
            ]);

            return ['success' => false, 'message' => __('Marketplace request failed.')];
        }
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    private static function dispatchHttpGet(string $path, array $query): array
    {
        $url = self::apiRoot().$path;

        try {
            $response = Http::timeout(20)
                ->withHeaders([
                    'User-Agent' => 'W3CMS-Core-Marketplace/1.0',
                    'Accept' => 'application/json',
                ])
                ->get($url, $query);

            if ($response->failed()) {
                return [
                    'success' => false,
                    'message' => __('Marketplace request failed (HTTP :status).', ['status' => $response->status()]),
                ];
            }

            $data = $response->json();

            return is_array($data) ? $data : ['success' => false, 'message' => __('Invalid marketplace response.')];
        } catch (\Throwable $e) {
            Log::warning('Remote marketplace engagement call failed.', [
                'path' => $path,
                'error' => $e->getMessage(),
            ]);

            return ['success' => false, 'message' => __('Marketplace request failed.')];
        }
    }
}