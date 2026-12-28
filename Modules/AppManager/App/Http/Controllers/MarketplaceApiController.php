<?php

namespace Modules\AppManager\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Modules\AppManager\App\Models\InstalledW3app;
use Modules\AppManager\App\Models\W3app;
use Modules\AppManager\App\Models\W3appDownload;
use Modules\AppManager\App\Models\W3appLike;
use Modules\AppManager\App\Models\W3appUserReview;
use Modules\AppManager\App\Models\W3appVersion;
use Modules\AppManager\App\Support\InstallationRegistry;
use Modules\AppManager\App\Support\MarketplaceApiAuth;
use Modules\AppManager\App\Support\MarketplaceApiPresenter;
use Modules\AppManager\App\Support\W3appStorage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Modules\AppManager\App\Support\MarketplaceCatalog;

/**
 * Public marketplace API — legacy contract from AppManager_BKP.zip (api/api/*).
 */
class MarketplaceApiController extends Controller
{
    public function api_themes(Request $request): JsonResponse
    {
        $types = MarketplaceApiPresenter::resolveTypes($request->input('type'), 'T');
        $query = MarketplaceCatalog::storefrontQuery($types);
        MarketplaceCatalog::applySearch($query, $request);
        $rows = $query->get();

        $themes = $rows
            ->map(fn (W3app $w3app) => MarketplaceApiPresenter::toStorefrontObject($w3app, false))
            ->filter(fn (\stdClass $row) => $row->package !== '')
            ->values();

        return response()->json([
            'success' => true,
            'themes' => $themes,
            'themes_count' => $themes->count(),
        ]);
    }

    public function api_modules(Request $request): JsonResponse
    {
        $types = MarketplaceApiPresenter::resolveTypes($request->input('type'), 'P');
        $query = MarketplaceCatalog::storefrontQuery($types);
        MarketplaceCatalog::applySearch($query, $request);
        $rows = $query->get();

        $modules = $rows
            ->map(fn (W3app $w3app) => MarketplaceApiPresenter::toStorefrontObject($w3app, true))
            ->filter(fn (\stdClass $row) => $row->package !== '')
            ->values();

        return response()->json([
            'success' => true,
            'modules' => $modules,
            'modules_count' => $modules->count(),
        ]);
    }

    public function app_detail(Request $request): JsonResponse
    {
        $slug = $request->input('slug');
        if (! $slug) {
            return response()->json([
                'success' => false,
                'module' => null,
                'message' => 'Missing slug parameter.',
            ]);
        }

        $types = MarketplaceApiPresenter::resolveTypes($request->input('type'), 'P');

        $w3app = MarketplaceCatalog::storefrontQuery($types)
            ->where('slug', $slug)
            ->with([
                'parent',
                'dependencies.dependencyW3app',
                'versions' => function ($q) {
                    $q->where('release_status', 1)
                        ->orderByRaw('COALESCE(released_at, created_at) DESC')
                        ->orderByDesc('id');
                },
            ])
            ->withCount('likes')
            ->withCount(['userReviews as user_reviews_count' => fn ($q) => $q->where('status', 1)])
            ->withAvg(['userReviews' => fn ($q) => $q->where('status', 1)], 'rating')
            ->first();

        if (! $w3app) {
            return response()->json([
                'success' => false,
                'module' => null,
                'message' => 'Module not found.',
            ]);
        }

        $module = MarketplaceApiPresenter::toDetailArray($w3app);

        $user = MarketplaceApiAuth::user($request);
        if ($user) {
            $w3app->setAttribute('user_liked', W3appLike::query()
                ->where('w3app_id', $w3app->id)
                ->where('user_id', $user->id)
                ->exists());
            MarketplaceApiPresenter::applyEngagementMetrics($module, $w3app, $user->id);

            $ownReview = W3appUserReview::query()
                ->where('w3app_id', $w3app->id)
                ->where('user_id', $user->id)
                ->first();
            if ($ownReview) {
                $module['user_review'] = [
                    'rating' => (int) $ownReview->rating,
                    'title' => $ownReview->title,
                    'review' => $ownReview->review,
                    'status' => (int) $ownReview->status,
                    'status_label' => config('appmanager.user_review_status.'.$ownReview->status, (string) $ownReview->status),
                ];
            }
        }

        if (($module['package'] ?? '') === '') {
            return response()->json([
                'success' => false,
                'module' => null,
                'message' => 'Module not found.',
            ]);
        }

        return response()->json([
            'success' => true,
            'module' => $module,
        ]);
    }

    public function api_module_versions(Request $request): JsonResponse
    {
        $slugs = array_filter(array_map('trim', (array) $request->input('slugs', [])));
        $versions = [];

        foreach ($slugs as $slug) {
            $versions[$slug] = Cache::remember(
                'appmanager.marketplace.published_version.'.$slug,
                now()->addMinutes(10),
                function () use ($slug) {
                    $w3app = W3app::query()
                        ->where('slug', $slug)
                        ->where('status', 'L')
                        ->with('publishedVersion')
                        ->first();

                    if (! $w3app || ! $w3app->publishedVersion) {
                        return '';
                    }

                    $packageFile = $w3app->publishedVersion->package_file;
                    if (! $packageFile || ! MarketplaceApiPresenter::packageExistsOnDisk($packageFile)) {
                        return '';
                    }

                    $recorded = trim((string) $w3app->publishedVersion->version);
                    if ($recorded !== '') {
                        return $recorded;
                    }

                    return MarketplaceApiPresenter::readPackageVersionFromZip($w3app);
                }
            );
        }

        return response()->json([
            'success' => true,
            'versions' => $versions,
        ]);
    }

    public function api_package(Request $request, string $slug): BinaryFileResponse|\Illuminate\Http\Response
    {
        $slug = trim($slug);
        $w3app = W3app::query()
            ->where('slug', $slug)
            ->where('status', 'L')
            ->with('publishedVersion')
            ->first();

        $version = $w3app?->publishedVersion;
        $file = $version?->package_file;
        $absolute = $file ? W3appStorage::absolutePath($file) : null;
        if (! $w3app || ! $version || ! $absolute) {
            abort(404, 'Package not available.');
        }

        $name = basename($absolute);
        if (! str_ends_with(strtolower($name), '.zip')) {
            $name .= '.zip';
        }

        if ($this->shouldRecordPackageDownload($request)) {
            $this->recordPackageDownload($request, $w3app, $version);
        }

        return response()->file($absolute, [
            'Content-Type' => 'application/zip',
            'Content-Disposition' => 'attachment; filename="'.$name.'"',
        ]);
    }

    public function api_install_report(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'slug' => 'required|string|max:255',
            'domain' => 'nullable|string|max:255',
            'event' => 'nullable|string|max:30',
            'status' => 'nullable|string|max:30',
            'version' => 'nullable|string|max:50',
        ]);

        $slug = trim((string) $validated['slug']);
        $w3app = W3app::query()->where('slug', $slug)->first();

        if (! $w3app) {
            return response()->json([
                'success' => false,
                'message' => 'Module not found.',
            ]);
        }

        $domainRaw = trim((string) ($validated['domain'] ?? ''));
        if ($domainRaw === '') {
            return response()->json(['success' => true]);
        }

        $domain = InstallationRegistry::normalizeDomain($domainRaw);
        if ($domain === null) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid installation identity.',
            ]);
        }

        $event = strtolower(trim((string) ($validated['event'] ?? '')));
        if (! in_array($event, InstallationRegistry::EVENTS, true)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid event or status.',
            ]);
        }

        $existing = InstalledW3app::query()
            ->where('w3app_id', $w3app->id)
            ->where('domain', $domain)
            ->first();

        $status = InstallationRegistry::resolveStatus($event, (string) ($validated['status'] ?? ''), $existing);
        if ($status === null) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid event or status.',
            ]);
        }

        if ($event === 'uninstalled' && ! $existing) {
            return response()->json(['success' => true]);
        }

        $versionStr = trim((string) ($validated['version'] ?? ''));
        $version = null;
        if ($versionStr !== '') {
            $version = W3appVersion::query()
                ->where('w3app_id', $w3app->id)
                ->where('version', $versionStr)
                ->orderByDesc('id')
                ->first();
            if (! $version) {
                return response()->json([
                    'success' => false,
                    'message' => 'Version not found.',
                ]);
            }
        }

        $needsVersion = $event === 'installed' || $event === 'updated' || ! $existing;
        if ($needsVersion && ! $version) {
            return response()->json([
                'success' => false,
                'message' => 'Version not found.',
            ]);
        }

        InstallationRegistry::apply($w3app, $domain, $event, $status, $version);

        return response()->json(['success' => true]);
    }

    private function shouldRecordPackageDownload(Request $request): bool
    {
        if (! $request->isMethod('GET')) {
            return false;
        }

        $range = trim((string) $request->header('Range', ''));
        if ($range === '') {
            return true;
        }

        return (bool) preg_match('/^bytes\s*=\s*0\s*-/i', $range);
    }

    private function recordPackageDownload(Request $request, W3app $w3app, W3appVersion $version): void
    {
        $reason = strtolower(trim((string) $request->header('X-W3CMS-Download-Reason', '')));
        $downloadType = $reason === 'update' ? 'update' : 'api';
        $domain = InstallationRegistry::normalizeDomain(
            (string) ($request->header('X-W3CMS-Site-Key') ?: $request->input('domain', ''))
        );

        try {
            W3appDownload::query()->create([
                'w3app_id' => $w3app->id,
                'version_id' => $version->id,
                'user_id' => null,
                'domain' => $domain,
                'technology_platform' => $w3app->technology_platform,
                'download_type' => $downloadType,
                'downloaded_at' => now(),
                'ip_address' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 512),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Marketplace package download log failed.', [
                'slug' => $w3app->slug,
                'error' => $e->getMessage(),
            ]);
        }
    }
}