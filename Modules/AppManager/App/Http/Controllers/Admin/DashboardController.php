<?php

namespace Modules\AppManager\App\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\AppManager\App\Models\W3app;
use Modules\AppManager\App\Models\W3appAuthor;
use Modules\AppManager\App\Models\W3appDownload;
use Modules\AppManager\App\Models\W3appSubmissionReview;
use Modules\AppManager\App\Models\W3appUserReview;
use Modules\AppManager\App\Models\W3appVersion;
use Modules\AppManager\App\Support\ReportDateRange;

class DashboardController extends AdminController
{
    public function index(Request $request)
    {
        if (! $request->hasAny(['sort_by', 'from', 'to', 'daterange'])) {
            $request->merge(['sort_by' => 'last_7_days']);
        }

        $page_title = __('appmanager::appmanager.title_analytics_reports');
        $page_tagline = __('appmanager::appmanager.tagline_analytics_reports');

        $range = ReportDateRange::resolve($request);
        $from = $range['from'];
        $to = $range['to'];
        $sortBy = $range['sort_by'];

        $w3appDate = function ($q) use ($from, $to) {
            if ($from) {
                $q->where('created_at', '>=', $from);
            }
            if ($to) {
                $q->where('created_at', '<=', $to);
            }
        };

        $downloadDate = function ($q) use ($from, $to) {
            if ($from) {
                $q->where('downloaded_at', '>=', $from);
            }
            if ($to) {
                $q->where('downloaded_at', '<=', $to);
            }
        };

        $downloadConstraint = function ($q) use ($from, $to) {
            if ($from) {
                $q->where('w3app_downloads.downloaded_at', '>=', $from);
            }
            if ($to) {
                $q->where('w3app_downloads.downloaded_at', '<=', $to);
            }
        };

        $typeMeta = [];
        foreach (['M', 'T', 'A'] as $type) {
            $typeMeta[$type] = [
                'downloads' => W3appDownload::query()
                    ->whereHas('w3app', fn ($w) => $w->where('type', $type))
                    ->when($from, fn ($q) => $q->where('downloaded_at', '>=', $from))
                    ->when($to, fn ($q) => $q->where('downloaded_at', '<=', $to))
                    ->count(),
                'avg_rating' => number_format((float) W3appUserReview::query()
                    ->whereHas('w3app', fn ($w) => $w->where('type', $type))
                    ->avg('rating'), 1),
            ];
        }

        $dashStats = [
            'w3apps_total' => W3app::query()->when($from || $to, $w3appDate)->count(),
            'modules' => W3app::query()->where('type', 'M')->when($from || $to, $w3appDate)->count(),
            'themes_website' => W3app::query()->where('type', 'T')->when($from || $to, $w3appDate)->count(),
            'themes_admin' => W3app::query()->where('type', 'A')->when($from || $to, $w3appDate)->count(),
            'downloads' => W3appDownload::query()->when($from || $to, $downloadDate)->count(),
            'authors' => W3appAuthor::query()->count(),
            'versions' => W3appVersion::query()->count(),
            'avg_rating' => number_format((float) W3appUserReview::query()->avg('rating'), 1),
            'type_meta' => $typeMeta,
        ];

        $topDownloaded = W3app::query()
            ->withCount(['downloads' => $downloadConstraint])
            ->having('downloads_count', '>', 0)
            ->orderByDesc('downloads_count')
            ->limit(10)
            ->get(['id', 'title', 'code', 'type', 'icon', 'preview_image']);

        $topDownloadMax = max(1, (int) ($topDownloaded->first()?->downloads_count ?? 1));

        $topRated = W3app::query()
            ->withCount('userReviews')
            ->withAvg('userReviews', 'rating')
            ->having('user_reviews_count', '>', 0)
            ->orderByDesc('user_reviews_avg_rating')
            ->limit(5)
            ->get(['id', 'title', 'type', 'icon', 'preview_image']);

        $mostActiveAuthors = W3appAuthor::query()
            ->withCount('w3apps')
            ->orderByDesc('w3apps_count')
            ->limit(5)
            ->get(['id', 'name', 'email']);

        $recentDownloads = W3appDownload::query()
            ->with(['w3app'])
            ->when($from || $to, $downloadDate)
            ->orderByDesc('downloaded_at')
            ->limit(5)
            ->get();

        $recentSubmissions = W3appSubmissionReview::query()
            ->with(['w3app'])
            ->when($from, fn ($q) => $q->where('created_at', '>=', $from))
            ->when($to, fn ($q) => $q->where('created_at', '<=', $to))
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        $chartFrom = $from ?? now()->copy()->subDays(11)->startOfDay();
        $chartTo = $to ?? now()->copy()->endOfDay();

        $downloadDaily = W3appDownload::query()
            ->selectRaw('DATE(downloaded_at) as day, w3apps.type as w3app_type, COUNT(*) as total')
            ->join('w3apps', 'w3apps.id', '=', 'w3app_downloads.w3app_id')
            ->whereBetween('downloaded_at', [$chartFrom, $chartTo])
            ->groupBy('day', 'w3app_type')
            ->orderBy('day')
            ->get();

        $days = collect();
        for ($d = $chartFrom->copy(); $d->lte($chartTo); $d->addDay()) {
            $days->push($d->toDateString());
        }

        $downloadSeries = ['M' => [], 'T' => [], 'A' => []];
        $downloadCategories = $days->map(fn ($d) => \Carbon\Carbon::parse($d)->format('M j'))->all();
        foreach ($days as $day) {
            foreach (array_keys($downloadSeries) as $type) {
                $downloadSeries[$type][] = (int) $downloadDaily
                    ->where('day', $day)
                    ->where('w3app_type', $type)
                    ->sum('total');
            }
        }

        $growthRows = W3app::query()
            ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as ym, type, COUNT(*) as total")
            ->when($from || $to, $w3appDate)
            ->groupBy('ym', 'type')
            ->orderBy('ym')
            ->get();

        $growthMonths = $growthRows->pluck('ym')->unique()->sort()->values();
        if ($growthMonths->isEmpty()) {
            $growthMonths = collect([now()->format('Y-m')]);
        }

        $growthSeries = ['M' => [], 'T' => [], 'A' => []];
        $growthCategories = $growthMonths->map(fn ($ym) => \Carbon\Carbon::createFromFormat('Y-m', $ym)->format('M Y'))->all();
        foreach ($growthMonths as $ym) {
            foreach (array_keys($growthSeries) as $type) {
                $growthSeries[$type][] = (int) $growthRows->where('ym', $ym)->where('type', $type)->sum('total');
            }
        }

        $statusCounts = W3app::query()
            ->select('status', DB::raw('COUNT(*) as total'))
            ->when($from || $to, $w3appDate)
            ->groupBy('status')
            ->pluck('total', 'status');

        $statusLabels = [];
        $statusSeries = [];
        foreach (config('appmanager.w3app_status', []) as $code => $label) {
            $count = (int) ($statusCounts[$code] ?? 0);
            if ($count > 0) {
                $statusLabels[] = $label;
                $statusSeries[] = $count;
            }
        }
        $statusTotal = (int) array_sum($statusSeries);

        $statusLegend = [];
        $statusColors = ['#22c55e', '#316AFF', '#f59e0b', '#94a3b8'];
        foreach ($statusLabels as $i => $label) {
            $val = $statusSeries[$i] ?? 0;
            $statusLegend[] = [
                'label' => $label,
                'value' => $val,
                'pct' => $statusTotal > 0 ? round(100 * $val / $statusTotal) : 0,
                'color' => $statusColors[$i % count($statusColors)],
            ];
        }

        $jsConfig = [
            'dashboardChart' => [
                'downloads' => [
                    'categories' => $downloadCategories,
                    'modules' => $downloadSeries['M'],
                    'websiteThemes' => $downloadSeries['T'],
                    'adminThemes' => $downloadSeries['A'],
                ],
                'growth' => [
                    'categories' => $growthCategories,
                    'modules' => $growthSeries['M'],
                    'websiteThemes' => $growthSeries['T'],
                    'adminThemes' => $growthSeries['A'],
                ],
                'status' => [
                    'labels' => $statusLabels,
                    'series' => $statusSeries,
                    'total' => $statusTotal,
                ],
            ],
        ];

        $filterFrom = $range['from_date'] ?? $chartFrom->toDateString();
        $filterTo = $range['to_date'] ?? $chartTo->toDateString();

        return view('appmanager::admin.dashboard.index', compact(
            'page_title',
            'page_tagline',
            'dashStats',
            'topDownloaded',
            'topDownloadMax',
            'topRated',
            'mostActiveAuthors',
            'recentDownloads',
            'recentSubmissions',
            'statusLegend',
            'jsConfig',
            'sortBy',
            'filterFrom',
            'filterTo',
        ));
    }
}