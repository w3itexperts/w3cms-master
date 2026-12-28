<?php

namespace Modules\AppManager\App\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\AppManager\App\Models\W3appAuthor;
use Modules\AppManager\App\Models\W3appSubmissionReview;
use Modules\AppManager\App\Support\ReportDateRange;
use Modules\AppManager\App\Support\SubmissionReviewQueue;

class SubmissionsController extends AdminController
{
    public function dashboard(Request $request)
    {
        if (! $request->hasAny(['sort_by', 'from', 'to', 'daterange'])) {
            $request->merge(['sort_by' => 'last_7_days']);
        }

        $page_title = __('appmanager::appmanager.title_submissions_review');
        $page_tagline = __('appmanager::appmanager.tagline_submissions_review');
        $breadcrumb_active = __('appmanager::appmanager.breadcrumb_submissions_review');

        $range = ReportDateRange::resolve($request);
        $from = $range['from'];
        $to = $range['to'];
        $sortBy = $range['sort_by'];

        $inRange = function ($q) use ($from, $to) {
            if ($from) {
                $q->where('created_at', '>=', $from);
            }
            if ($to) {
                $q->where('created_at', '<=', $to);
            }
        };

        $stats = [
            'queue' => W3appSubmissionReview::query()->whereIn('review_status', SubmissionReviewQueue::ACTIVE_REVIEW_STATUSES)->when($from || $to, $inRange)->count(),
            'pending' => W3appSubmissionReview::query()->where('review_status', 1)->when($from || $to, $inRange)->count(),
            'in_review' => W3appSubmissionReview::query()->where('review_status', 2)->when($from || $to, $inRange)->count(),
            'approved' => W3appSubmissionReview::query()->where('review_status', 3)->when($from || $to, $inRange)->count(),
            'rejected' => W3appSubmissionReview::query()->where('review_status', 4)->when($from || $to, $inRange)->count(),
            'changes' => W3appSubmissionReview::query()->where('review_status', 5)->when($from || $to, $inRange)->count(),
        ];

        $recentSubmissions = W3appSubmissionReview::query()
            ->with(['w3app.author', 'version'])
            ->whereIn('review_status', SubmissionReviewQueue::ACTIVE_REVIEW_STATUSES)
            ->when($from || $to, $inRange)
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        $recentDecisions = W3appSubmissionReview::query()
            ->with(['w3app.author', 'version'])
            ->whereIn('review_status', SubmissionReviewQueue::TERMINAL_REVIEW_STATUSES)
            ->when($from, fn ($q) => $q->where('reviewed_at', '>=', $from))
            ->when($to, fn ($q) => $q->where('reviewed_at', '<=', $to))
            ->orderByDesc('reviewed_at')
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        $typeBreakdown = W3appSubmissionReview::query()
            ->join('w3apps', 'w3apps.id', '=', 'w3app_submission_reviews.w3app_id')
            ->selectRaw('w3apps.type, COUNT(*) as total')
            ->when($from || $to, function ($q) use ($from, $to) {
                if ($from) {
                    $q->where('w3app_submission_reviews.created_at', '>=', $from);
                }
                if ($to) {
                    $q->where('w3app_submission_reviews.created_at', '<=', $to);
                }
            })
            ->groupBy('w3apps.type')
            ->pluck('total', 'type');

        $typeLabels = [];
        $typeSeries = [];
        $typeTotal = (int) $typeBreakdown->sum();
        foreach (config('appmanager.w3app_types', []) as $code => $label) {
            $count = (int) ($typeBreakdown[$code] ?? 0);
            if ($count > 0) {
                $typeLabels[] = $label;
                $typeSeries[] = $count;
            }
        }

        $chartFrom = $from ?? now()->copy()->subDays(6)->startOfDay();
        $chartTo = $to ?? now()->copy()->endOfDay();
        $days = collect();
        for ($d = $chartFrom->copy(); $d->lte($chartTo); $d->addDay()) {
            $days->push($d->copy());
        }
        if ($days->isEmpty()) {
            $days = collect([now()->startOfDay()]);
        }
        $trendCategories = $days->map(fn ($d) => $d->format('M j'))->all();
        $trendSubmitted = [];
        $trendApproved = [];
        $trendRejected = [];
        foreach ($days as $day) {
            $date = $day->toDateString();
            $trendSubmitted[] = W3appSubmissionReview::query()->whereDate('created_at', $date)->count();
            $trendApproved[] = W3appSubmissionReview::query()->where('review_status', 3)->whereDate('reviewed_at', $date)->count();
            $trendRejected[] = W3appSubmissionReview::query()->where('review_status', 4)->whereDate('reviewed_at', $date)->count();
        }

        $filterFrom = $range['from_date'] ?? $chartFrom->toDateString();
        $filterTo = $range['to_date'] ?? $chartTo->toDateString();

        $jsConfig = [
            'submissionChart' => [
                'trend' => [
                    'categories' => $trendCategories,
                    'submitted' => $trendSubmitted,
                    'approved' => $trendApproved,
                    'rejected' => $trendRejected,
                ],
                'byType' => [
                    'labels' => $typeLabels,
                    'series' => $typeSeries,
                    'total' => $typeTotal,
                ],
            ],
        ];

        return view('appmanager::admin.submissions.dashboard', compact(
            'page_title',
            'page_tagline',
            'breadcrumb_active',
            'stats',
            'recentSubmissions',
            'recentDecisions',
            'typeBreakdown',
            'typeTotal',
            'jsConfig',
            'sortBy',
            'filterFrom',
            'filterTo',
        ));
    }

    public function pending(Request $request)
    {
        $page_title = __('appmanager::appmanager.title_pending_submissions');
        $page_tagline = __('appmanager::appmanager.tagline_pending_submissions');
        $breadcrumb_active = __('appmanager::appmanager.breadcrumb_pending_submissions');

        $submissions = $this->submissionsQuery($request)
            ->when($request->filled('review_status') && $request->input('review_status') !== '', function ($q) use ($request) {
                $q->where('review_status', (int) $request->input('review_status'));
            }, function ($q) use ($request) {
                if (! $request->has('search')) {
                    $q->whereIn('review_status', SubmissionReviewQueue::ACTIVE_REVIEW_STATUSES);
                }
            })
            ->orderByDesc('id')
            ->paginate(config('Reading.nodes_per_page', 15))
            ->withQueryString();

        $authors = W3appAuthor::query()->orderBy('name')->get(['id', 'name']);

        $monthStart = now()->copy()->startOfMonth();
        $monthEnd = now()->copy()->endOfMonth();
        $stats = [
            'pending' => W3appSubmissionReview::query()
                ->whereIn('review_status', SubmissionReviewQueue::ACTIVE_REVIEW_STATUSES)
                ->count(),
            'approved_month' => W3appSubmissionReview::query()
                ->where('review_status', 3)
                ->whereBetween('reviewed_at', [$monthStart, $monthEnd])
                ->count(),
            'rejected_month' => W3appSubmissionReview::query()
                ->where('review_status', 4)
                ->whereBetween('reviewed_at', [$monthStart, $monthEnd])
                ->count(),
            'total' => W3appSubmissionReview::query()->count(),
        ];

        return view('appmanager::admin.submissions.pending', compact(
            'page_title',
            'page_tagline',
            'breadcrumb_active',
            'submissions',
            'authors',
            'stats',
        ));
    }

    public function history(Request $request)
    {
        $page_title = __('appmanager::appmanager.title_submission_history');
        $page_tagline = __('appmanager::appmanager.tagline_submission_history');
        $breadcrumb_active = __('appmanager::appmanager.breadcrumb_submission_history');

        $submissions = $this->submissionsQuery($request)
            ->when($request->filled('review_status') && $request->input('review_status') !== '', function ($q) use ($request) {
                $q->where('review_status', (int) $request->input('review_status'));
            }, function ($q) use ($request) {
                if (! $request->has('search')) {
                    $q->whereIn('review_status', SubmissionReviewQueue::TERMINAL_REVIEW_STATUSES);
                }
            })
            ->orderByDesc('id')
            ->paginate(config('Reading.nodes_per_page', 15))
            ->withQueryString();

        $authors = W3appAuthor::query()->orderBy('name')->get(['id', 'name']);

        $stats = [
            'total' => W3appSubmissionReview::query()->count(),
            'approved' => W3appSubmissionReview::query()->where('review_status', 3)->count(),
            'rejected' => W3appSubmissionReview::query()->where('review_status', 4)->count(),
            'changes' => W3appSubmissionReview::query()->where('review_status', 5)->count(),
            'pending' => W3appSubmissionReview::query()
                ->whereIn('review_status', SubmissionReviewQueue::ACTIVE_REVIEW_STATUSES)
                ->count(),
        ];

        return view('appmanager::admin.submissions.history', compact(
            'page_title',
            'page_tagline',
            'breadcrumb_active',
            'submissions',
            'authors',
            'stats',
        ));
    }

    public function view($id)
    {
        $submission = W3appSubmissionReview::query()
            ->with([
                'w3app.author',
                'w3app.categories',
                'w3app.dependencies.dependencyW3app',
                'version',
            ])
            ->findOrFail($id);

        $page_title = __('appmanager::appmanager.title_submission_detail');
        $page_tagline = __('appmanager::appmanager.tagline_submission_detail');
        $breadcrumb_active = __('appmanager::appmanager.breadcrumb_submission_detail');

        return view('appmanager::admin.submissions.view', compact(
            'page_title',
            'page_tagline',
            'breadcrumb_active',
            'submission',
        ));
    }

    public function update(Request $request, $id): RedirectResponse
    {
        $submission = W3appSubmissionReview::query()->with('version')->findOrFail($id);

        $data = $request->validate([
            'review_status' => 'required|integer|in:3,4,5',
            'review_type' => 'required|integer|between:1,4',
            'review_notes' => 'required|string|max:1000',
        ]);

        $userId = auth()->id();
        if ($userId === null) {
            return redirect()->back()->with('error', __('appmanager::appmanager.flash_auth_required'));
        }

        DB::transaction(function () use ($submission, $data, $userId) {
            $submission->update([
                'review_status' => (int) $data['review_status'],
                'review_type' => (int) $data['review_type'],
                'review_notes' => $data['review_notes'],
                'reviewer_id' => $userId,
                'reviewed_at' => now(),
            ]);

            $submission->load('version');
            SubmissionReviewQueue::syncVersionReleaseFromSubmissionDecision(
                $submission,
                (int) $data['review_status']
            );
        });

        return redirect()
            ->route('admin.appmanager.submissions.view', $submission->id)
            ->with('success', __('appmanager::appmanager.flash_submission_updated'));
    }

    protected function submissionsQuery(Request $request)
    {
        return W3appSubmissionReview::query()
            ->with(['w3app.author', 'version'])
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = $request->input('q');
                $q->where(function ($inner) use ($term) {
                    $inner->whereHas('w3app', function ($w) use ($term) {
                        $w->where('title', 'like', '%'.$term.'%')
                            ->orWhere('code', 'like', '%'.$term.'%')
                            ->orWhere('keywords', 'like', '%'.$term.'%');
                    });
                });
            })
            ->when($request->filled('type'), function ($q) use ($request) {
                $q->whereHas('w3app', fn ($w) => $w->where('type', $request->input('type')));
            })
            ->when($request->filled('platform'), function ($q) use ($request) {
                $q->whereHas('w3app', fn ($w) => $w->where('technology_platform', $request->input('platform')));
            })
            ->when($request->filled('author'), function ($q) use ($request) {
                $q->whereHas('w3app', fn ($w) => $w->where('author_id', $request->integer('author')));
            })
            ->when($request->filled('from'), function ($q) use ($request) {
                $q->whereDate('created_at', '>=', $request->input('from'));
            })
            ->when($request->filled('to'), function ($q) use ($request) {
                $q->whereDate('created_at', '<=', $request->input('to'));
            })
            ->when($request->filled('keywords'), function ($q) use ($request) {
                $term = $request->input('keywords');
                $q->whereHas('w3app', fn ($w) => $w->where('keywords', 'like', '%'.$term.'%'));
            });
    }
}