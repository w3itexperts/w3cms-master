<?php

namespace Modules\AppManager\App\Http\Controllers\Admin;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Modules\AppManager\App\Models\InstalledW3app;
use Modules\AppManager\App\Models\W3app;
use Modules\AppManager\App\Models\W3appDownload;
use Modules\AppManager\App\Models\W3appVersion;
use Modules\AppManager\App\Support\ReportDateRange;

class DownloadsController extends AdminController
{
    public function analytics(Request $request)
    {
        $page_title = __('appmanager::appmanager.title_download_analytics');
        $page_tagline = __('appmanager::appmanager.tagline_download_analytics');
        $breadcrumb_active = __('appmanager::appmanager.breadcrumb_download_analytics');

        $from = $request->input('from', now()->subDays(30)->toDateString());
        $to = $request->input('to', now()->toDateString());

        $stats = [
            'total' => W3appDownload::query()->count(),
            'period' => W3appDownload::query()->whereBetween(DB::raw('DATE(downloaded_at)'), [$from, $to])->count(),
            'unique_users' => W3appDownload::query()->whereBetween(DB::raw('DATE(downloaded_at)'), [$from, $to])->distinct('user_id')->count('user_id'),
            'w3apps_downloaded' => (int) W3appDownload::query()->whereBetween(DB::raw('DATE(downloaded_at)'), [$from, $to])->distinct('w3app_id')->count('w3app_id'),
        ];

        $daily = W3appDownload::query()
            ->selectRaw('DATE(downloaded_at) as day, COUNT(*) as total')
            ->whereBetween(DB::raw('DATE(downloaded_at)'), [$from, $to])
            ->groupBy('day')
            ->orderBy('day')
            ->get();

        $dailyUnique = W3appDownload::query()
            ->selectRaw('DATE(downloaded_at) as day, COUNT(DISTINCT user_id) as total')
            ->whereBetween(DB::raw('DATE(downloaded_at)'), [$from, $to])
            ->groupBy('day')
            ->orderBy('day')
            ->get()
            ->pluck('total', 'day');

        $byW3appType = W3appDownload::query()
            ->join('w3apps', 'w3apps.id', '=', 'w3app_downloads.w3app_id')
            ->selectRaw('w3apps.type, COUNT(*) as total')
            ->whereBetween(DB::raw('DATE(w3app_downloads.downloaded_at)'), [$from, $to])
            ->groupBy('w3apps.type')
            ->pluck('total', 'type');

        $typeLabels = config('appmanager.w3app_types', []);
        $typeColors = ['M' => '#316AFF', 'T' => '#22c55e', 'A' => '#F59E0B', 'S' => '#8b5cf6'];
        $typeLegend = [];
        $donutLabels = [];
        $donutSeries = [];
        $donutColors = [];
        $typeTotal = (int) $byW3appType->sum();
        foreach (['M', 'T', 'A', 'S'] as $code) {
            $count = (int) ($byW3appType[$code] ?? 0);
            if ($count <= 0) {
                continue;
            }
            $donutLabels[] = $typeLabels[$code] ?? $code;
            $donutSeries[] = $count;
            $donutColors[] = $typeColors[$code] ?? '#94a3b8';
            $typeLegend[] = [
                'label' => $typeLabels[$code] ?? $code,
                'value' => $count,
                'pct' => $typeTotal > 0 ? round(($count / $typeTotal) * 100, 1) : 0,
                'color' => $typeColors[$code] ?? '#94a3b8',
            ];
        }

        $periodDays = max(1, Carbon::parse($from)->diffInDays(Carbon::parse($to)) + 1);
        $prevFrom = Carbon::parse($from)->subDays($periodDays)->toDateString();
        $prevTo = Carbon::parse($from)->subDay()->toDateString();

        $topRaw = W3appDownload::query()
            ->select('w3app_id', DB::raw('COUNT(*) as download_count'))
            ->whereBetween(DB::raw('DATE(downloaded_at)'), [$from, $to])
            ->groupBy('w3app_id')
            ->orderByDesc('download_count')
            ->limit(5)
            ->get();

        $w3appsTop = W3app::query()
            ->whereIn('id', $topRaw->pluck('w3app_id'))
            ->get()
            ->keyBy('id');

        $prevCounts = $topRaw->isEmpty()
            ? collect()
            : W3appDownload::query()
                ->select('w3app_id', DB::raw('COUNT(*) as c'))
                ->whereBetween(DB::raw('DATE(downloaded_at)'), [$prevFrom, $prevTo])
                ->whereIn('w3app_id', $topRaw->pluck('w3app_id'))
                ->groupBy('w3app_id')
                ->pluck('c', 'w3app_id');

        $topProducts = $topRaw->map(function ($row) use ($w3appsTop, $prevCounts) {
            $current = (int) $row->download_count;
            $prev = (int) ($prevCounts[$row->w3app_id] ?? 0);
            $growthPct = null;
            if ($prev > 0) {
                $growthPct = round((($current - $prev) / $prev) * 100, 1);
            }

            return (object) [
                'w3app' => $w3appsTop[$row->w3app_id] ?? null,
                'download_count' => $current,
                'growth_pct' => $growthPct,
            ];
        });

        $recentDownloads = W3appDownload::query()
            ->with(['w3app', 'version'])
            ->whereBetween(DB::raw('DATE(downloaded_at)'), [$from, $to])
            ->orderByDesc('downloaded_at')
            ->limit(5)
            ->get();

        $chartCategories = $daily->pluck('day')->map(fn ($d) => (string) $d)->values()->all();
        $chartDownloads = $daily->pluck('total')->map(fn ($n) => (int) $n)->values()->all();
        $chartUnique = collect($chartCategories)->map(fn ($day) => (int) ($dailyUnique[$day] ?? 0))->values()->all();

        $chartConfig = [
            'categories' => $chartCategories,
            'downloads' => $chartDownloads,
            'uniqueDownloaders' => $chartUnique,
            'byW3appType' => [
                'labels' => $donutLabels,
                'series' => $donutSeries,
                'colors' => $donutColors,
                'total' => $typeTotal,
                'legend' => $typeLegend,
            ],
        ];

        $jsConfig = ['downloadChart' => $chartConfig];

        return view('appmanager::admin.downloads.analytics', compact(
            'page_title',
            'page_tagline',
            'breadcrumb_active',
            'stats',
            'from',
            'to',
            'chartConfig',
            'jsConfig',
            'topProducts',
            'recentDownloads',
            'typeLegend',
            'typeTotal',
        ));
    }

    public function history(Request $request)
    {
        $page_title = __('appmanager::appmanager.title_download_history');
        $page_tagline = __('appmanager::appmanager.tagline_download_history');
        $breadcrumb_active = __('appmanager::appmanager.breadcrumb_download_history');

        if ($request->filled('from') || $request->filled('to')) {
            $request->merge(['sort_by' => 'range']);
        }
        $range = ReportDateRange::resolve($request);
        $from = $range['from'];
        $to = $range['to'];
        $filterFrom = $range['from_date'] ?? '';
        $filterTo = $range['to_date'] ?? '';

        $inDownloadRange = function ($q) use ($from, $to) {
            if ($from) {
                $q->where('downloaded_at', '>=', $from);
            }
            if ($to) {
                $q->where('downloaded_at', '<=', $to);
            }
        };

        $statsQuery = W3appDownload::query()->when($from || $to, $inDownloadRange);
        $stats = [
            'total' => (clone $statsQuery)->count(),
            'unique_users' => (int) (clone $statsQuery)->whereNotNull('user_id')->distinct('user_id')->count('user_id'),
            'unique_w3apps' => (int) (clone $statsQuery)->distinct('w3app_id')->count('w3app_id'),
        ];

        $downloads = W3appDownload::query()
            ->with(['w3app', 'version'])
            ->when($from || $to, $inDownloadRange)
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = $request->input('q');
                $q->where(function ($inner) use ($term) {
                    $inner->where('ip_address', 'like', '%'.$term.'%')
                        ->orWhere('domain', 'like', '%'.$term.'%')
                        ->orWhereHas('w3app', function ($w) use ($term) {
                            $w->where('title', 'like', '%'.$term.'%')
                                ->orWhere('code', 'like', '%'.$term.'%');
                        })
                        ->orWhereHas('version', fn ($v) => $v->where('version', 'like', '%'.$term.'%'));
                });
            })
            ->when($request->filled('w3app_type'), function ($q) use ($request) {
                $q->whereHas('w3app', fn ($w) => $w->where('type', $request->input('w3app_type')));
            })
            ->when($request->filled('download_type'), function ($q) use ($request) {
                $q->where('download_type', $request->input('download_type'));
            })
            ->when($request->filled('user_id'), function ($q) use ($request) {
                $q->where('user_id', $request->integer('user_id'));
            })
            ->orderByDesc('downloaded_at')
            ->paginate(config('Reading.nodes_per_page', 15))
            ->withQueryString();

        return view('appmanager::admin.downloads.history', compact(
            'page_title',
            'page_tagline',
            'breadcrumb_active',
            'downloads',
            'stats',
            'filterFrom',
            'filterTo',
        ));
    }

    public function installations(Request $request)
    {
        $page_title = __('appmanager::appmanager.title_installations');
        $page_tagline = __('appmanager::appmanager.tagline_installations');
        $breadcrumb_active = __('appmanager::appmanager.breadcrumb_installations');

        $stats = [
            'installations' => InstalledW3app::query()->count(),
            'w3apps' => W3app::query()->count(),
            'active' => InstalledW3app::query()->where('status', 'active')->count(),
            'disabled' => InstalledW3app::query()->where('status', 'disabled')->count(),
            'uninstalled' => InstalledW3app::query()->where('status', 'uninstalled')->count(),
            'unique_domains' => (int) InstalledW3app::query()->whereNotNull('domain')->distinct('domain')->count('domain'),
        ];

        $installations = InstalledW3app::query()
            ->with(['w3app', 'version'])
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = $request->input('q');
                $q->where(function ($inner) use ($term) {
                    $inner->where('domain', 'like', '%'.$term.'%')
                        ->orWhereHas('w3app', function ($w) use ($term) {
                            $w->where('title', 'like', '%'.$term.'%')
                                ->orWhere('code', 'like', '%'.$term.'%');
                        });
                });
            })
            ->when($request->filled('w3app_type'), function ($q) use ($request) {
                $q->whereHas('w3app', fn ($w) => $w->where('type', $request->input('w3app_type')));
            })
            ->when($request->filled('status'), function ($q) use ($request) {
                $q->where('status', $request->input('status'));
            })
            ->when($request->filled('technology_platform'), function ($q) use ($request) {
                $q->whereHas('w3app', fn ($w) => $w->where('technology_platform', $request->input('technology_platform')));
            })
            ->when($request->filled('version_id'), function ($q) use ($request) {
                $q->where('w3app_version_id', $request->integer('version_id'));
            })
            ->when($request->filled('domain'), function ($q) use ($request) {
                $q->where('domain', 'like', '%'.$request->input('domain').'%');
            })
            ->when($this->parseFilterDate($request->input('installed_from')), function ($q, $from) {
                $q->whereDate('installed_at', '>=', $from);
            })
            ->when($this->parseFilterDate($request->input('installed_to')), function ($q, $to) {
                $q->whereDate('installed_at', '<=', $to);
            })
            ->orderByDesc('id')
            ->paginate(config('Reading.nodes_per_page', 15))
            ->withQueryString();

        $versions = W3appVersion::query()
            ->orderByDesc('id')
            ->limit(200)
            ->get(['id', 'version', 'w3app_id']);

        return view('appmanager::admin.installations.index', compact(
            'page_title',
            'page_tagline',
            'breadcrumb_active',
            'stats',
            'installations',
            'versions',
        ));
    }

    public function exportAnalytics(Request $request): StreamedResponse
    {
        $from = $request->input('from', now()->subDays(30)->toDateString());
        $to = $request->input('to', now()->toDateString());
        $filename = 'w3app-download-analytics-'.$from.'-'.$to.'.csv';

        return response()->streamDownload(function () use ($from, $to) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'ID',
                'W3App Code',
                'W3App Title',
                'W3App Type',
                'Version',
                'Download Type',
                'User ID',
                'Domain',
                'IP Address',
                'Downloaded At',
            ]);

            W3appDownload::query()
                ->with(['w3app', 'version'])
                ->whereBetween(DB::raw('DATE(downloaded_at)'), [$from, $to])
                ->orderByDesc('downloaded_at')
                ->chunkById(250, function ($rows) use ($handle) {
                    $typeLabels = config('appmanager.w3app_types', []);
                    foreach ($rows as $download) {
                        fputcsv($handle, [
                            $download->id,
                            $download->w3app?->code ?? '',
                            $download->w3app?->title ?? '',
                            $typeLabels[$download->w3app?->type ?? ''] ?? ($download->w3app?->type ?? ''),
                            $download->version?->version ?? '',
                            $download->download_type ?? '',
                            $download->user_id ?? '',
                            $download->domain ?? '',
                            $download->ip_address ?? '',
                            $download->downloaded_at?->format('Y-m-d H:i:s') ?? '',
                        ]);
                    }
                });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}