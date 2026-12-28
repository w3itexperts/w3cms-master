<?php

namespace Modules\AppManager\App\Http\Controllers\Admin;

use App\Support\ModuleDependencies;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Modules\AppManager\App\Models\W3app;
use Modules\AppManager\App\Models\W3appAuthor;
use Modules\AppManager\App\Models\W3appCategory;
use Modules\AppManager\App\Models\W3appDependency;
use Modules\AppManager\App\Models\W3appFile;
use Modules\AppManager\App\Models\W3appVersion;
use Illuminate\Support\Facades\Cache;
use Modules\AppManager\App\Support\ModulePackageManifest;
use Modules\AppManager\App\Support\SubmissionReviewQueue;
use Modules\AppManager\App\Support\W3appStorage;
use Modules\AppManager\App\Support\W3appCategoryTree;
use Modules\AppManager\App\Support\W3appSchema;
use Throwable;

class W3appsController extends AdminController
{
    public function index(Request $request)
    {
        $page_title = __('appmanager::appmanager.title_w3apps');
        $page_tagline = __('appmanager::appmanager.tagline_w3apps_catalog');
        $breadcrumb_active = __('appmanager::appmanager.title_all_w3apps');
        $listTitle = __('appmanager::appmanager.title_all_w3apps');

        // Parent/child tree when browsing; a search or filter falls back to the flat list
        // so matching child apps are not hidden under a parent that did not match.
        $parentKey = W3appSchema::parentForeignKey();
        $isTree = ! collect(['title', 'author_id', 'type', 'technology_platform', 'status', 'launching_date_from', 'launching_date_to', 'keywords', 'feature_tags'])
            ->contains(fn ($key) => $request->filled($key));

        $perPage = $this->perPage($request);
        $w3apps = W3app::query()
            ->catalog($request)
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->input('type')))
            ->when($isTree, fn ($q) => $q->whereNull($parentKey))
            ->paginate($perPage)
            ->withQueryString();

        $childrenByParent = collect();
        $totalCount = $w3apps->total();
        if ($isTree) {
            $childApps = W3app::query()
                ->with(['author', 'latestVersion'])
                ->withCount('downloads')
                ->whereNotNull($parentKey)
                ->orderBy('title')
                ->get();
            $childrenByParent = $childApps->groupBy($parentKey);
            $totalCount += $childApps->count();
        }

        $authors = W3appAuthor::query()->orderBy('name')->get(['id', 'name', 'email']);

        return view('appmanager::admin.w3apps.index', compact(
            'page_title',
            'page_tagline',
            'breadcrumb_active',
            'listTitle',
            'w3apps',
            'authors',
            'perPage',
            'isTree',
            'childrenByParent',
            'totalCount',
        ));
    }

    public function create()
    {
        return view('appmanager::admin.w3apps.form', $this->formViewData());
    }

    public function edit($id)
    {
        $w3app = W3app::query()
            ->with(['latestVersion', 'categories', 'dependencies.dependencyW3app', 'children', 'screenshotFiles'])
            ->findOrFail($id);

        return view('appmanager::admin.w3apps.form', $this->formViewData($w3app));
    }

    public function view($id)
    {
        $parentKey = W3appSchema::parentForeignKey();

        $w3app = W3app::query()
            ->with([
                'author',
                'latestVersion',
                'versions',
                'categories',
                'dependencies.dependencyW3app',
                'parent',
                'children',
                'files',
                'screenshotFiles',
                'supportingFiles',
                'submissionReviews',
            ])
            ->withCount(['downloads', 'userReviews', 'installations'])
            ->withAvg('userReviews', 'rating')
            ->findOrFail($id);

        $page_title = __('appmanager::appmanager.title_w3app_detail');
        $page_tagline = __('appmanager::appmanager.tagline_w3app_detail');
        $breadcrumb_active = $w3app->title;

        $downloadMonths = [];
        $downloadCounts = [];
        $monthKeys = [];
        for ($i = 11; $i >= 0; $i--) {
            $month = now()->copy()->subMonths($i);
            $downloadMonths[] = $month->format('M');
            $monthKeys[] = $month->format('Y-m');
            $downloadCounts[] = 0;
        }
        $from = now()->copy()->subMonths(11)->startOfMonth();
        $groupedDownloads = $w3app->downloads()
            ->where('downloaded_at', '>=', $from)
            ->get(['downloaded_at'])
            ->groupBy(fn ($row) => optional($row->downloaded_at)->format('Y-m'))
            ->map->count();
        foreach ($monthKeys as $index => $key) {
            $downloadCounts[$index] = (int) ($groupedDownloads[$key] ?? 0);
        }
        $lastMonthCount = $downloadCounts[11] ?? 0;
        $prevMonthCount = $downloadCounts[10] ?? 0;
        $downloadTrendPct = $prevMonthCount > 0
            ? (int) round((($lastMonthCount - $prevMonthCount) / $prevMonthCount) * 100)
            : ($lastMonthCount > 0 ? 100 : 0);

        $ratingTotal = (int) $w3app->user_reviews_count;
        $ratingAvg = $ratingTotal ? round((float) $w3app->user_reviews_avg_rating, 1) : 0;
        $ratingBars = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
        if ($ratingTotal > 0) {
            $starCounts = $w3app->userReviews()
                ->selectRaw('rating, COUNT(*) as aggregate')
                ->groupBy('rating')
                ->pluck('aggregate', 'rating');
            foreach ($ratingBars as $star => $unused) {
                $ratingBars[$star] = (int) round((((int) ($starCounts[$star] ?? 0)) / $ratingTotal) * 100);
            }
        }

        $latestReview = $w3app->submissionReviews->sortByDesc('id')->first();

        return view('appmanager::admin.w3apps.show', compact(
            'page_title',
            'page_tagline',
            'breadcrumb_active',
            'w3app',
            'parentKey',
            'downloadMonths',
            'downloadCounts',
            'downloadTrendPct',
            'ratingAvg',
            'ratingTotal',
            'ratingBars',
            'latestReview',
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->persistW3app($request);
    }

    public function update(Request $request, $id): RedirectResponse
    {
        $w3app = W3app::query()->findOrFail($id);

        return $this->persistW3app($request, $w3app);
    }

    public function destroy(Request $request, $id): RedirectResponse
    {
        $w3app = W3app::query()->with(['files', 'versions', 'latestVersion'])->findOrFail($id);

        try {
            DB::transaction(function () use ($w3app) {
                $w3app->downloads()->delete();
                W3appDependency::query()
                    ->where('w3app_id', $w3app->id)
                    ->orWhere('dependency_w3app_id', $w3app->id)
                    ->delete();
                $this->deleteStoredFiles($w3app);
                $w3app->files()->delete();
                $w3app->categories()->detach();
                $w3app->submissionReviews()->delete();
                $w3app->userReviews()->delete();
                $w3app->installations()->delete();
                $w3app->themePresets()->delete();
                $w3app->versions()->delete();
                $w3app->delete();
            });
        } catch (Throwable $e) {
            report($e);

            return redirect()
                ->back()
                ->with('error', __('appmanager::appmanager.flash_w3app_delete_failed'));
        }

        return redirect()
            ->route('admin.appmanager.w3apps.index')
            ->with('success', __('appmanager::appmanager.flash_w3app_deleted'));
    }

    public function saveWizardStep(Request $request, $id = null): JsonResponse
    {
        $step = (int) $request->input('step', 0);
        if ($step < 1 || $step > 5) {
            return $this->wizardJsonError(__('appmanager::appmanager.wizard_invalid_step'), 422, ['step' => [$step]]);
        }

        $w3app = null;
        if ($id !== null && $id !== '') {
            $w3app = W3app::query()->with(['latestVersion', 'categories'])->findOrFail($id);
        } elseif ($step > 1) {
            return $this->wizardJsonError(__('appmanager::appmanager.wizard_record_required'), 422);
        }

        if ($w3app) {
            $allowed = $w3app->resolvedWizardCompletedStep() + 1;
            if ($step > $allowed) {
                return $this->wizardJsonError(__('appmanager::appmanager.wizard_complete_previous'), 422, [], [
                    'step' => $step,
                    'completed_step' => (int) $w3app->wizard_completed_step,
                    'max_step' => min(5, $allowed),
                ]);
            }
        }

        try {
            $w3app = DB::transaction(function () use ($request, $w3app, $step) {
                $this->validateWizardStep($request, $w3app, $step);
                $w3app = $this->persistWizardStep($request, $w3app, $step);
                $w3app->wizard_completed_step = max((int) ($w3app->wizard_completed_step ?? 0), $step);
                $w3app->save();

                return $w3app->fresh(['latestVersion']);
            });
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => __('appmanager::appmanager.wizard_validation_failed'),
                'step' => $step,
                'errors' => $e->errors(),
            ], 422);
        } catch (Throwable $e) {
            report($e);

            return $this->wizardJsonError($e->getMessage(), 500);
        }

        $manifestNotes = (array) $request->attributes->get('module_manifest_notes', []);

        $payload = [
            'success' => true,
            'message' => __('appmanager::appmanager.wizard_step_saved', ['step' => $step]).($manifestNotes !== [] ? ' '.implode(' ', $manifestNotes) : ''),
            'manifest_notes' => $manifestNotes,
            'w3app_id' => $w3app->id,
            'step' => $step,
            'completed_step' => (int) $w3app->wizard_completed_step,
            'next_step' => $step < 5 ? $step + 1 : 5,
            'edit_url' => route('admin.appmanager.w3apps.edit', $w3app->id),
            'wizard_step_url' => route('admin.appmanager.w3apps.wizard_step_update', $w3app->id),
            'wizard_draft_url' => route('admin.appmanager.w3apps.wizard_draft_update', $w3app->id),
            'wizard_complete_url' => route('admin.appmanager.w3apps.wizard_complete', $w3app->id),
        ];
        if ($step === 5) {
            $w3app->load('dependencies.dependencyW3app');
            $payload['dependencies'] = $this->dependencyRowsPayload($w3app);
        }

        return response()->json($payload);
    }

    public function saveWizardDraft(Request $request, $id = null): JsonResponse
    {
        $resumeStep = max(1, min(5, (int) $request->input('resume_step', $request->input('step', 1))));

        $w3app = null;
        if ($id !== null && $id !== '') {
            $w3app = W3app::query()->with(['latestVersion', 'categories'])->findOrFail($id);
        }

        try {
            $w3app = DB::transaction(function () use ($request, $w3app) {
                $this->validateWizardDraft($request, $w3app);

                return $this->persistWizardDraft($request, $w3app);
            });
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => __('appmanager::appmanager.wizard_validation_failed'),
                'step' => $resumeStep,
                'errors' => $e->errors(),
            ], 422);
        } catch (Throwable $e) {
            report($e);

            return $this->wizardJsonError($e->getMessage(), 500);
        }

        $editUrl = route('admin.appmanager.w3apps.edit', $w3app->id).'?step='.$resumeStep;

        return response()->json([
            'success' => true,
            'message' => __('appmanager::appmanager.flash_w3app_draft_saved'),
            'w3app_id' => $w3app->id,
            'resume_step' => $resumeStep,
            'completed_step' => (int) $w3app->wizard_completed_step,
            'edit_url' => $editUrl,
            'wizard_step_url' => route('admin.appmanager.w3apps.wizard_step_update', $w3app->id),
            'wizard_draft_url' => route('admin.appmanager.w3apps.wizard_draft_update', $w3app->id),
            'wizard_complete_url' => route('admin.appmanager.w3apps.wizard_complete', $w3app->id),
        ]);
    }

    public function completeWizard(Request $request, $id): JsonResponse
    {
        $w3app = W3app::query()->with(['latestVersion', 'categories'])->findOrFail($id);

        try {
            DB::transaction(function () use ($request, $w3app) {
                for ($s = 1; $s <= 5; $s++) {
                    $this->validateWizardStep($request, $w3app, $s, true);
                }
                $this->assertWizardComplete($w3app);
                $this->persistWizardStep($request, $w3app, 1);
                $this->persistWizardStep($request, $w3app, 2);
                $this->persistWizardStep($request, $w3app, 3);
                $this->persistWizardStep($request, $w3app, 4);
                $this->persistWizardStep($request, $w3app, 5);

                $releaseStatus = (int) $request->input('release_status', 1);
                $version = $w3app->fresh(['latestVersion'])->latestVersion;
                if ($version) {
                    $previousReleaseStatus = (int) $version->release_status;
                    $version->release_status = in_array($releaseStatus, [1, 2, 3, 4, 5], true) ? $releaseStatus : 1;
                    if ($version->release_status === 1 && $w3app->status === 'P') {
                        $w3app->update(['status' => 'D']);
                    }
                    if ((int) $version->release_status === 1 && ! $version->released_at) {
                        $version->released_at = now();
                    }
                    $version->save();
                    if ((int) $version->release_status === 1) {
                        $w3app->touch();
                    }
                    SubmissionReviewQueue::syncIfVersionInReview($version, $previousReleaseStatus);
                }

                $w3app->wizard_completed_step = 5;
                $w3app->save();
            });
        } catch (ValidationException $e) {
            $errorStep = $this->firstWizardErrorStep($e->errors());

            return response()->json([
                'success' => false,
                'message' => __('appmanager::appmanager.wizard_validation_failed'),
                'step' => $errorStep,
                'errors' => $e->errors(),
            ], 422);
        } catch (Throwable $e) {
            report($e);

            return $this->wizardJsonError($e->getMessage(), 500);
        }

        $isEdit = (bool) $request->input('is_edit', false);

        return response()->json([
            'success' => true,
            'message' => $isEdit
                ? __('appmanager::appmanager.flash_w3app_updated')
                : __('appmanager::appmanager.flash_w3app_created'),
            'w3app_id' => (int) $w3app->id,
            'redirect_url' => route('admin.appmanager.w3apps.view', $w3app->id),
        ]);
    }

    protected function wizardJsonError(string $message, int $status = 422, array $errors = [], array $extra = []): JsonResponse
    {
        return response()->json(array_merge([
            'success' => false,
            'message' => $message,
            'errors' => $errors,
        ], $extra), $status);
    }

    protected function wizardStepFieldMap(): array
    {
        return [
            1 => ['type', 'title', 'slug', 'excerpt', 'description', 'author_id', 'code', 'launching_date', 'status', 'keywords', 'feature_tags', 'is_core', 'is_featured'],
            2 => ['version', 'release_type', 'development_status', 'release_status', 'demo_link', 'documentation_link', 'icon', 'preview_image', 'screenshots', 'package_file', 'remove_screenshot_ids', 'minimum_w3cms_version', 'minimum_php_version', 'release_notes'],
            3 => ['category_ids', 'category_primary_id', 'category_map_sort_order'],
            4 => ['parent_id'],
            5 => ['dependencies'],
        ];
    }

    protected function firstWizardErrorStep(array $errors): int
    {
        $map = $this->wizardStepFieldMap();
        $keys = array_keys($errors);
        foreach ($map as $step => $fields) {
            foreach ($keys as $key) {
                $base = explode('.', $key)[0];
                if (in_array($base, $fields, true)) {
                    return $step;
                }
            }
        }

        return 1;
    }

    protected function validateWizardStep(Request $request, ?W3app $w3app, int $step, bool $final = false): void
    {
        $rules = $this->wizardStepRules($request, $w3app, $step, $final);
        Validator::make($request->all(), $rules)->validate();
    }

    protected function validateWizardDraft(Request $request, ?W3app $w3app): void
    {
        $id = $w3app?->id;
        $parentKey = W3appSchema::parentForeignKey();

        Validator::make($request->all(), [
            'title' => 'required|string|max:191',
            'type' => 'required|in:A,T,M,S',
            'slug' => [
                'nullable',
                'string',
                'max:191',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('w3apps', 'slug')->ignore($id),
            ],
            'code' => $w3app
                ? ['nullable', 'string', 'max:100']
                : [
                    'nullable',
                    'string',
                    'max:100',
                    Rule::unique('w3apps', 'code'),
                ],
            'author_id' => 'nullable|exists:w3app_authors,id',
            'status' => 'nullable|in:P,D,TM,L',
            'excerpt' => 'nullable|string|max:200',
            'description' => 'nullable|string',
            'keywords' => 'nullable|string',
            'feature_tags' => 'nullable|string',
            'launching_date' => 'nullable|date',
            'is_core' => 'sometimes|boolean',
            'is_featured' => 'sometimes|boolean',
            'version' => 'nullable|string|max:50',
            'release_type' => 'nullable|in:major,minor,patch',
            'development_status' => 'nullable|in:P,D,TM,L',
            'release_status' => 'nullable|integer|between:1,5',
            'demo_link' => 'nullable|string|max:2048',
            'documentation_link' => 'nullable|string|max:2048',
            'icon' => 'nullable|image|max:5120',
            'preview_image' => 'nullable|image|max:5120',
            'screenshots' => 'nullable|array',
            'screenshots.*' => 'image|max:5120',
            'package_file' => 'nullable|file|mimes:zip|max:102400',
            'minimum_w3cms_version' => 'nullable|string|max:50',
            'minimum_php_version' => 'nullable|string|max:50',
            'release_notes' => 'nullable|string|max:5000',
            'remove_screenshot_ids' => 'nullable|array',
            'remove_screenshot_ids.*' => 'integer',
            'category_ids' => 'nullable|array',
            'category_ids.*' => 'integer|exists:w3app_categories,id',
            'category_primary_id' => 'nullable|integer|exists:w3app_categories,id',
            'category_map_sort_order' => 'nullable|array',
            'parent_id' => [
                'nullable',
                Rule::exists('w3apps', 'id'),
                Rule::notIn(array_filter([$id])),
            ],
            $parentKey => [
                'nullable',
                Rule::exists('w3apps', 'id'),
                Rule::notIn(array_filter([$id])),
            ],
            'dependencies' => 'nullable|array',
            'dependencies.*.dependency_w3app_id' => 'nullable|integer|exists:w3apps,id',
            'dependencies.*.dependency_type' => 'nullable|in:R,O,C',
            'dependencies.*.minimum_version' => 'nullable|string|max:50',
            'dependencies.*.maximum_version' => 'nullable|string|max:50',
            'dependencies.*.notes' => 'nullable|string|max:250',
            'resume_step' => 'nullable|integer|between:1,5',
        ])->validate();
    }

    protected function persistWizardDraft(Request $request, ?W3app $w3app): W3app
    {
        $request->merge([
            'release_status' => 2,
            'is_wizard_draft' => true,
        ]);

        $completedStep = (int) ($w3app?->wizard_completed_step ?? 0);

        $payload = [
            'type' => $request->input('type'),
            'title' => $request->input('title'),
            'author_id' => $request->input('author_id'),
            'description' => $request->input('description'),
            'keywords' => $this->normalizeTagString($request->input('keywords')),
            'feature_tags' => $this->normalizeTagString($request->input('feature_tags')),
            'demo_link' => $request->input('demo_link'),
            'documentation_link' => $request->input('documentation_link'),
            'launching_date' => $request->input('launching_date'),
            'is_core' => $request->boolean('is_core'),
            'is_featured' => $request->boolean('is_featured'),
            'status' => 'P',
        ];
        if (W3appSchema::hasExcerpt()) {
            $payload['excerpt'] = $request->input('excerpt');
        } elseif ($request->filled('excerpt') && ! $request->filled('description')) {
            $payload['description'] = '<p>'.e($request->input('excerpt')).'</p>';
        }
        if ($w3app) {
            unset($payload['code']);
            $w3app->update($payload);
        } else {
            $payload['slug'] = $this->uniqueSlug($request->input('slug', ''), $request->input('title', ''), null);
            $payload['code'] = $request->input('code');
            $payload['technology_platform'] = 'L';
            $payload['wizard_completed_step'] = 0;
            $w3app = $this->storeNewW3app($payload);
        }

        if (
            $request->filled('version')
            || $request->filled('release_type')
            || $request->filled('development_status')
            || $request->filled('minimum_w3cms_version')
            || $request->filled('minimum_php_version')
            || $request->filled('release_notes')
            || $request->hasFile('package_file')
        ) {
            $this->syncInitialVersion($request, $w3app);
        }

        if (
            $request->hasFile('icon')
            || $request->hasFile('preview_image')
            || $request->hasFile('screenshots')
            || $request->hasFile('package_file')
            || filled($request->input('remove_screenshot_ids'))
        ) {
            $w3app->unsetRelation('latestVersion');
            $w3app->load('latestVersion');
            $this->syncMedia($request, $w3app);
        }

        $w3app = $w3app->fresh(['latestVersion']);

        if ($w3app->latestVersion) {
            $w3app->latestVersion->release_status = 2;
            $w3app->latestVersion->save();
        }

        if ($request->has('category_ids')) {
            $this->syncCategories($w3app, $request);
        }

        $parentKey = W3appSchema::parentForeignKey();
        if ($request->has('parent_id') || $request->has($parentKey) || $request->has('dependencies')) {
            $parentId = ($request->has('parent_id') || $request->has($parentKey))
                ? $request->input('parent_id', $request->input($parentKey))
                : $w3app->{$parentKey};
            $rows = $request->has('dependencies')
                ? $this->normalizeDependencyRows($w3app, (array) $request->input('dependencies', []))
                : null;
            $this->assertDependencyGraph($w3app, $parentId, $rows);
        }
        if ($request->has('parent_id') || $request->has($parentKey)) {
            $parentId = $request->input('parent_id', $request->input($parentKey));
            $w3app->update([$parentKey => ($parentId !== null && $parentId !== '') ? $parentId : null]);
        }

        if ($request->has('dependencies')) {
            $this->syncDependencies($w3app, $request);
        }

        ModulePackageManifest::syncDraftPackages($w3app->fresh() ?? $w3app);

        if ($completedStep > 0) {
            $w3app->wizard_completed_step = $completedStep;
            $w3app->save();
        }

        return $w3app->fresh(['latestVersion', 'categories']);
    }

    protected function wizardStepRules(Request $request, ?W3app $w3app, int $step, bool $final = false): array
    {
        $id = $w3app?->id;
        $parentKey = W3appSchema::parentForeignKey();
        $hasIcon = filled($w3app?->icon);
        $hasCover = filled($w3app?->preview_image);
        $hasPackage = filled($w3app?->latestVersion?->package_file);

        if ($step === 1) {
            return [
                'type' => 'required|in:A,T,M,S',
                'title' => 'required|string|max:191',
                'slug' => [
                    $w3app ? 'nullable' : 'required',
                    'string',
                    'max:191',
                    'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                    Rule::unique('w3apps', 'slug')->ignore($id),
                ],
                'code' => $w3app
                    ? ['nullable', 'string', 'max:100']
                    : [
                        'required',
                        'string',
                        'max:100',
                        Rule::unique('w3apps', 'code'),
                    ],
                'author_id' => 'required|exists:w3app_authors,id',
                'status' => 'required|in:P,D,TM,L',
                'excerpt' => 'required|string|max:200',
                'description' => 'required|string',
                'keywords' => 'nullable|string',
                'feature_tags' => 'nullable|string',
                'launching_date' => 'nullable|date',
                'is_core' => 'sometimes|boolean',
                'is_featured' => 'sometimes|boolean',
            ];
        }

        if ($step === 2) {
            $allowInitialPackage = ! $hasPackage;

            return [
                'demo_link' => 'nullable|string|max:2048',
                'documentation_link' => 'nullable|string|max:2048',
                'icon' => [
                    Rule::requiredIf(! $hasIcon),
                    'nullable',
                    'image',
                    'mimes:jpg,jpeg,png,svg,gif,webp,avif',
                    'max:5120',
                ],
                'preview_image' => [
                    Rule::requiredIf(! $hasCover),
                    'nullable',
                    'image',
                    'mimes:jpg,jpeg,png,svg,gif,webp,avif',
                    'max:5120',
                ],
                'screenshots' => 'nullable|array',
                'screenshots.*' => 'image|mimes:jpg,jpeg,png,svg,gif,webp,avif|max:5120',
                'package_file' => [
                    Rule::requiredIf($allowInitialPackage),
                    'nullable',
                    'file',
                    'mimes:zip',
                    'max:102400',
                ],
                'minimum_w3cms_version' => $allowInitialPackage ? 'required|string|max:50' : 'nullable|string|max:50',
                'minimum_php_version' => $allowInitialPackage ? 'required|string|max:50' : 'nullable|string|max:50',
                'release_notes' => 'nullable|string|max:5000',
                'remove_screenshot_ids' => 'nullable|array',
                'remove_screenshot_ids.*' => 'integer',
            ];
        }

        if ($step === 3) {
            return [
                'category_ids' => 'required|array|min:1',
                'category_ids.*' => 'integer|exists:w3app_categories,id',
                'category_primary_id' => 'nullable|integer|exists:w3app_categories,id',
                'category_map_sort_order' => 'nullable|array',
            ];
        }

        if ($step === 4) {
            return [
                'parent_id' => [
                    'nullable',
                    'exists:w3apps,id',
                    Rule::notIn(array_filter([$id])),
                ],
            ];
        }

        return [
            'dependencies' => 'nullable|array',
            'dependencies.*.dependency_w3app_id' => 'required|exists:w3apps,id',
            'dependencies.*.dependency_type' => 'required|in:R,O,C',
            'dependencies.*.minimum_version' => 'nullable|string|max:50',
            'dependencies.*.maximum_version' => 'nullable|string|max:50',
            'dependencies.*.notes' => 'nullable|string|max:250',
        ];
    }

    protected function persistWizardStep(Request $request, ?W3app $w3app, int $step): W3app
    {
        if ($step === 1) {
            $payload = [
                'type' => $request->input('type'),
                'title' => $request->input('title'),
                'code' => $request->input('code'),
                'author_id' => $request->input('author_id'),
                'status' => $request->input('status', 'P'),
                'description' => $request->input('description'),
                'keywords' => $this->normalizeTagString($request->input('keywords')),
                'feature_tags' => $this->normalizeTagString($request->input('feature_tags')),
                'demo_link' => $request->input('demo_link'),
                'documentation_link' => $request->input('documentation_link'),
                'launching_date' => $request->input('launching_date'),
                'is_core' => $request->boolean('is_core'),
                'is_featured' => $request->boolean('is_featured'),
            ];
            if (W3appSchema::hasExcerpt()) {
                $payload['excerpt'] = $request->input('excerpt');
            } elseif ($request->filled('excerpt') && ! $request->filled('description')) {
                $payload['description'] = '<p>'.e($request->input('excerpt')).'</p>';
            }
            if ($w3app) {
                unset($payload['slug'], $payload['code']);
                $w3app->update($payload);
            } else {
                $payload['slug'] = $this->uniqueSlug($request->input('slug', ''), $request->input('title', ''), null);
                $payload['technology_platform'] = 'L';
                $payload['wizard_completed_step'] = 0;
                $w3app = $this->storeNewW3app($payload);
            }

            ModulePackageManifest::syncDraftPackages($w3app->fresh() ?? $w3app);

            return $w3app;
        }

        if (! $w3app) {
            throw ValidationException::withMessages(['step' => [__('appmanager::appmanager.wizard_record_required')]]);
        }

        if ($step === 2) {
            $w3app->update([
                'demo_link' => $request->input('demo_link'),
                'documentation_link' => $request->input('documentation_link'),
            ]);
            $hasPackage = filled($w3app->fresh()->latestVersion?->package_file);
            if (! $hasPackage) {
                $this->syncInitialVersion($request, $w3app);
            }
            $w3app->unsetRelation('latestVersion');
            $w3app->load('latestVersion');
            if ($w3app->latestVersion) {
                SubmissionReviewQueue::syncIfVersionInReview($w3app->latestVersion);
            }
            $this->syncMedia($request, $w3app, allowPackageUpload: ! $hasPackage);
            $w3app->load('latestVersion');
            if ($w3app->latestVersion) {
                SubmissionReviewQueue::syncIfVersionInReview($w3app->latestVersion);
            }

            return $w3app->fresh(['latestVersion']);
        }

        if ($step === 3) {
            $this->syncCategories($w3app, $request);

            return $w3app;
        }

        if ($step === 4) {
            $parentKey = W3appSchema::parentForeignKey();
            $parentId = $request->input('parent_id');
            $parentId = ($parentId !== null && $parentId !== '') ? $parentId : null;
            $this->assertDependencyGraph($w3app, $parentId, null);
            $w3app->update([$parentKey => $parentId]);
            ModulePackageManifest::syncDraftPackages($w3app->fresh() ?? $w3app);

            return $w3app;
        }

        $this->syncDependencies($w3app, $request);
        ModulePackageManifest::syncDraftPackages($w3app->fresh() ?? $w3app);

        return $w3app;
    }

    protected function assertWizardComplete(W3app $w3app): void
    {
        $w3app->load(['latestVersion', 'categories']);
        $errors = [];
        if (! $w3app->icon) {
            $errors['icon'] = [__('validation.required', ['attribute' => 'icon'])];
        }
        if (! $w3app->preview_image) {
            $errors['preview_image'] = [__('validation.required', ['attribute' => 'preview image'])];
        }
        if (! $w3app->latestVersion?->package_file) {
            $errors['package_file'] = [__('validation.required', ['attribute' => 'package file'])];
        }
        if ($w3app->categories->isEmpty()) {
            $errors['category_ids'] = [__('validation.required', ['attribute' => 'categories'])];
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    protected function persistW3app(Request $request, ?W3app $w3app = null): RedirectResponse
    {
        $isDraft = $request->input('save_action') === 'draft';
        $data = $this->validateW3app($request, $w3app, $isDraft);

        try {
            $w3app = DB::transaction(function () use ($request, $w3app, $data) {
                if ($w3app) {
                    $w3app->update($data);
                } else {
                    $w3app = $this->storeNewW3app($data);
                }

                $this->syncInitialVersion($request, $w3app);
                $w3app->unsetRelation('latestVersion');
                $w3app->load('latestVersion');
                $this->syncMedia($request, $w3app);
                $this->syncCategories($w3app, $request);
                $this->syncDependencies($w3app, $request);

                return $w3app->fresh(['latestVersion']);
            });
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            report($e);

            return redirect()
                ->back()
                ->withInput()
                ->with('error', $e->getMessage());
        }

        $flash = $isDraft
            ? __('appmanager::appmanager.flash_w3app_draft_saved')
            : ($request->routeIs('admin.appmanager.w3apps.store')
                ? __('appmanager::appmanager.flash_w3app_created')
                : __('appmanager::appmanager.flash_w3app_updated'));
        $manifestNotes = (array) $request->attributes->get('module_manifest_notes', []);
        if ($manifestNotes !== []) {
            $flash .= ' '.implode(' ', $manifestNotes);
        }

        if ($isDraft) {
            return redirect()
                ->route('admin.appmanager.w3apps.edit', $w3app->id)
                ->with('success', $flash);
        }

        return redirect()
            ->route('admin.appmanager.w3apps.view', $w3app->id)
            ->with('success', $flash);
    }

    protected function formViewData(?W3app $w3app = null): array
    {
        $page_title = __('appmanager::appmanager.title_w3apps');
        $page_tagline = __('appmanager::appmanager.tagline_w3app_wizard');
        $breadcrumb_active = $w3app
            ? __('appmanager::appmanager.title_edit_w3app')
            : __('appmanager::appmanager.breadcrumb_add_w3app');

        $authors = W3appAuthor::query()->orderBy('name')->get();
        $categoryRoots = W3appCategoryTree::rootsWithChildren();
        $parentOptions = W3app::query()
            ->when($w3app, fn ($q) => $q->where('id', '!=', $w3app->id))
            ->orderBy('title')
            ->get(['id', 'title', 'code']);

        $dependencyOptions = $parentOptions;
        $existingDependencies = $w3app?->dependencies ?? collect();
        $childW3apps = $w3app?->children ?? collect();
        $screenshotFiles = $w3app?->screenshotFiles ?? collect();

        $selectedCategoryIds = collect(old('category_ids', $w3app
            ? $w3app->categories->pluck('id')->all()
            : []
        ))->map(fn ($id) => (int) $id)->all();

        $categoryPrimaryId = old('category_primary_id', $w3app
            ? $w3app->categories->first(fn (W3appCategory $c) => (bool) $c->pivot->is_primary)?->id
            : null
        );
        $categoryPrimaryId = ($categoryPrimaryId === '' || $categoryPrimaryId === null)
            ? null
            : (int) $categoryPrimaryId;

        $parentKey = W3appSchema::parentForeignKey();
        $currentParentId = $w3app ? $w3app->{$parentKey} : null;
        $wizardCompletedStep = $w3app ? $w3app->resolvedWizardCompletedStep() : 0;
        $generatedCode = $w3app?->code ?: $this->uniqueCode();
        $defaultLaunchingDate = $this->defaultFormDateTime();

        return compact(
            'page_title',
            'page_tagline',
            'breadcrumb_active',
            'w3app',
            'authors',
            'categoryRoots',
            'parentOptions',
            'dependencyOptions',
            'existingDependencies',
            'childW3apps',
            'screenshotFiles',
            'selectedCategoryIds',
            'categoryPrimaryId',
            'currentParentId',
            'parentKey',
            'wizardCompletedStep',
            'generatedCode',
            'defaultLaunchingDate',
        );
    }

    protected function validateW3app(Request $request, ?W3app $w3app = null, bool $isDraft = false): array
    {
        $id = $w3app?->id;
        $parentKey = W3appSchema::parentForeignKey();
        $required = $isDraft ? 'nullable' : 'required';

        $validated = $request->validate([
            'title' => 'required|string|max:191',
            'slug' => [
                $isDraft ? 'nullable' : 'required',
                'string',
                'max:191',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('w3apps', 'slug')->ignore($id),
            ],
            'code' => $w3app
                ? ['nullable', 'string', 'max:100']
                : [
                    $isDraft ? 'nullable' : 'required',
                    'string',
                    'max:100',
                    Rule::unique('w3apps', 'code'),
                ],
            'type' => 'required|in:A,T,M,S',
            'author_id' => $required.'|nullable|exists:w3app_authors,id',
            'technology_platform' => 'nullable|in:L,PD,C,Ck',
            'status' => $required.'|nullable|in:P,D,TM,L',
            'excerpt' => $required.'|nullable|string|max:200',
            'description' => $required.'|nullable|string',
            'keywords' => 'nullable|string',
            'feature_tags' => 'nullable|string',
            'demo_link' => 'nullable|string|max:2048',
            'documentation_link' => 'nullable|string|max:2048',
            'launching_date' => 'nullable|date',
            'is_core' => 'sometimes|boolean',
            'is_featured' => 'sometimes|boolean',
            'version' => ($id || $isDraft ? 'nullable' : 'required').'|string|max:50',
            'release_type' => 'nullable|in:major,minor,patch',
            'development_status' => 'nullable|in:P,D,TM,L',
            'release_status' => 'nullable|integer|between:1,5',
            'parent_id' => [
                'nullable',
                'exists:w3apps,id',
                Rule::notIn(array_filter([$id])),
            ],
            'category_ids' => $isDraft ? 'nullable|array' : 'required|array|min:1',
            'category_ids.*' => 'integer|exists:w3app_categories,id',
            'icon' => 'nullable|image|max:5120',
            'preview_image' => 'nullable|image|max:5120',
            'screenshots' => 'nullable|array',
            'screenshots.*' => 'image|max:5120',
            'package_file' => 'nullable|file|mimes:zip|max:102400',
            'remove_screenshot_ids' => 'nullable|array',
            'remove_screenshot_ids.*' => 'integer',
            'dependencies' => 'nullable|array',
            'dependencies.*.dependency_w3app_id' => 'required|exists:w3apps,id',
            'dependencies.*.dependency_type' => 'required|in:R,O,C',
            'dependencies.*.minimum_version' => 'nullable|string|max:50',
            'dependencies.*.maximum_version' => 'nullable|string|max:50',
            'dependencies.*.notes' => 'nullable|string|max:250',
        ]);

        $validated['keywords'] = $this->normalizeTagString($request->input('keywords'));
        $validated['feature_tags'] = $this->normalizeTagString($request->input('feature_tags'));

        if ($w3app) {
            unset($validated['slug'], $validated['code']);
        } else {
            $validated['slug'] = $this->uniqueSlug($validated['slug'] ?? '', $validated['title'], $id);
            if (empty($validated['code'])) {
                $validated['code'] = $this->uniqueCode();
            }
        }
        $validated['is_core'] = $request->boolean('is_core');
        $validated['is_featured'] = $request->boolean('is_featured');
        if (empty($validated['status'])) {
            $validated['status'] = 'P';
        }
        if ($w3app) {
            unset($validated['technology_platform']);
        } else {
            $validated['technology_platform'] = 'L';
        }

        if (! W3appSchema::hasExcerpt()) {
            if (! empty($validated['excerpt']) && empty($validated['description'])) {
                $validated['description'] = '<p>'.e($validated['excerpt']).'</p>';
            }
            unset($validated['excerpt']);
        }

        unset(
            $validated['category_ids'],
            $validated['icon'],
            $validated['preview_image'],
            $validated['screenshots'],
            $validated['package_file'],
            $validated['remove_screenshot_ids'],
            $validated['dependencies'],
            $validated['version'],
            $validated['release_type'],
            $validated['development_status'],
            $validated['release_status'],
        );

        $parentId = $request->input('parent_id');
        if ($parentKey !== 'parent_id') {
            unset($validated['parent_id']);
            $validated[$parentKey] = ($parentId !== null && $parentId !== '') ? $parentId : null;
        } else {
            $validated['parent_id'] = $parentId ?: null;
        }

        return $validated;
    }

    protected function syncCategories(W3app $w3app, Request $request): void
    {
        $ids = $request->input('category_ids', []);
        if (! is_array($ids) || $ids === []) {
            $w3app->categories()->detach();

            return;
        }

        $primaryId = (int) $request->input('category_primary_id', 0);
        $sortByCategory = $request->input('category_map_sort_order', []);

        $sync = [];
        foreach (array_values($ids) as $index => $rawId) {
            $categoryId = (int) $rawId;
            if ($categoryId < 1) {
                continue;
            }
            $sync[$categoryId] = [
                'is_primary' => $primaryId > 0 ? $categoryId === $primaryId : $index === 0,
                'sort_order' => (int) ($sortByCategory[$categoryId] ?? $sortByCategory[$rawId] ?? $index),
            ];
        }

        $w3app->categories()->sync($sync);
    }

    /**
     * @param  list<array<string, mixed>>|null  $rows  Null keeps the stored required edges.
     */
    protected function assertDependencyGraph(W3app $w3app, mixed $parentId, ?array $rows): void
    {
        if (! $w3app->getKey()) {
            return;
        }

        $parentKey = W3appSchema::parentForeignKey();
        $apps = W3app::query()->get(['id', 'slug', $parentKey]);
        $slugById = [];
        foreach ($apps as $app) {
            $slugById[(int) $app->id] = trim((string) $app->slug);
        }

        $selfId = (int) $w3app->id;
        $selfSlug = $slugById[$selfId] ?? trim((string) $w3app->slug);
        if (! ModuleDependencies::isSlug($selfSlug)) {
            return;
        }

        $edges = [];
        foreach ($slugById as $slug) {
            if (ModuleDependencies::isSlug($slug)) {
                $edges[$slug] = [];
            }
        }
        foreach ($apps as $app) {
            if ((int) $app->id === $selfId) {
                continue;
            }
            $slug = $slugById[(int) $app->id] ?? '';
            $pid = (int) ($app->{$parentKey} ?? 0);
            $parentSlug = $slugById[$pid] ?? '';
            if (ModuleDependencies::isSlug($slug) && ModuleDependencies::isSlug($parentSlug)) {
                $edges[$slug][] = $parentSlug;
            }
        }

        $stored = W3appDependency::query()->where('dependency_type', 'R')->get(['w3app_id', 'dependency_w3app_id']);
        foreach ($stored as $dep) {
            if ((int) $dep->w3app_id === $selfId) {
                continue;
            }
            $from = $slugById[(int) $dep->w3app_id] ?? '';
            $to = $slugById[(int) $dep->dependency_w3app_id] ?? '';
            if (ModuleDependencies::isSlug($from) && ModuleDependencies::isSlug($to)) {
                $edges[$from][] = $to;
            }
        }

        $parentId = (int) ($parentId ?? 0);
        if ($parentId === $selfId) {
            throw ValidationException::withMessages([
                'parent_id' => ['A module cannot use itself as its parent.'],
            ]);
        }
        $parentSlug = $slugById[$parentId] ?? '';
        if ($parentId > 0 && ! ModuleDependencies::isSlug($parentSlug)) {
            throw ValidationException::withMessages([
                'parent_id' => ['The parent module has no exact marketplace slug.'],
            ]);
        }

        $selfEdges = ModuleDependencies::isSlug($parentSlug) ? [$parentSlug] : [];
        if ($rows === null) {
            foreach ($stored as $dep) {
                if ((int) $dep->w3app_id !== $selfId) {
                    continue;
                }
                $to = $slugById[(int) $dep->dependency_w3app_id] ?? '';
                if (ModuleDependencies::isSlug($to)) {
                    $selfEdges[] = $to;
                }
            }
        } else {
            foreach ($rows as $row) {
                if (($row['dependency_type'] ?? '') !== 'R') {
                    continue;
                }
                $to = trim((string) ($row['slug'] ?? ''));
                if (ModuleDependencies::isSlug($to)) {
                    $selfEdges[] = $to;
                }
            }
        }

        $edges[$selfSlug] = array_values(array_unique($selfEdges));
        $cycle = ModuleDependencies::cyclePath($edges, $selfSlug);
        if ($cycle) {
            throw ValidationException::withMessages([
                'dependencies' => ['Circular dependency: '.implode(' → ', $cycle).'.'],
            ]);
        }
    }

    /**
     * @param  list<mixed>  $rows
     * @return list<array{dependency_w3app_id: int, dependency_type: string, minimum_version: ?string, maximum_version: ?string, notes: ?string, slug: string}>
     */
    protected function normalizeDependencyRows(W3app $w3app, array $rows): array
    {
        $ids = [];
        foreach ($rows as $row) {
            if (is_array($row) && (int) ($row['dependency_w3app_id'] ?? 0) > 0) {
                $ids[] = (int) $row['dependency_w3app_id'];
            }
        }
        $slugs = $ids === []
            ? collect()
            : W3app::query()->whereIn('id', $ids)->pluck('slug', 'id');

        $normalized = [];
        $seen = [];
        foreach ($rows as $index => $row) {
            if (! is_array($row)) {
                throw ValidationException::withMessages([
                    'dependencies.'.$index => ['A dependency row is invalid.'],
                ]);
            }
            $depId = (int) ($row['dependency_w3app_id'] ?? 0);
            if ($depId < 1) {
                continue;
            }
            $type = (string) ($row['dependency_type'] ?? '');
            if (ModuleDependencies::typeFromCode($type) === null) {
                throw ValidationException::withMessages([
                    'dependencies.'.$index.'.dependency_type' => ['Choose required, optional, or conflict.'],
                ]);
            }
            if ($depId === (int) $w3app->id) {
                throw ValidationException::withMessages([
                    'dependencies.'.$index.'.dependency_w3app_id' => ['A module cannot depend on itself.'],
                ]);
            }
            if (isset($seen[$depId])) {
                throw ValidationException::withMessages([
                    'dependencies.'.$index.'.dependency_w3app_id' => ['This module is already listed as a dependency.'],
                ]);
            }
            $min = ModuleDependencies::parseVersion($row['minimum_version'] ?? null);
            $max = ModuleDependencies::parseVersion($row['maximum_version'] ?? null);
            if ($min['error'] || $max['error']) {
                throw ValidationException::withMessages([
                    'dependencies.'.$index.'.minimum_version' => [$min['error'] ?: $max['error']],
                ]);
            }
            if ($min['value'] !== null && $max['value'] !== null && version_compare($min['value'], $max['value'], '>')) {
                throw ValidationException::withMessages([
                    'dependencies.'.$index.'.maximum_version' => ['The minimum version cannot be higher than the maximum version.'],
                ]);
            }
            $slug = trim((string) ($slugs[$depId] ?? ''));
            if (! ModuleDependencies::isSlug($slug)) {
                throw ValidationException::withMessages([
                    'dependencies.'.$index.'.dependency_w3app_id' => ['The selected module has no exact marketplace slug.'],
                ]);
            }
            $seen[$depId] = $slug;
            $notes = trim((string) ($row['notes'] ?? ''));
            $normalized[] = [
                'dependency_w3app_id' => $depId,
                'dependency_type' => $type,
                'minimum_version' => $min['value'],
                'maximum_version' => $max['value'],
                'notes' => $notes === '' ? null : mb_substr($notes, 0, 250),
                'slug' => $slug,
            ];
        }

        return $normalized;
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function dependencyRowsPayload(W3app $w3app): array
    {
        return $w3app->dependencies
            ->map(function ($dep) {
                $related = $dep->dependencyW3app;
                $type = (string) $dep->dependency_type;

                return [
                    'dependency_w3app_id' => $dep->dependency_w3app_id,
                    'dependency_type' => $type,
                    'type_label' => config('appmanager.dependency_type.'.$type, $type),
                    'badge' => config('appmanager.dependency_type_badges.'.$type, 'bg-secondary-subtle text-secondary'),
                    'minimum_version' => $dep->minimum_version,
                    'maximum_version' => $dep->maximum_version,
                    'notes' => $dep->notes,
                    'title' => $related->title ?? ('#'.$dep->dependency_w3app_id),
                    'code' => $related->code ?? '',
                ];
            })
            ->values()
            ->all();
    }

    protected function syncDependencies(W3app $w3app, Request $request): void
    {
        $rows = $request->input('dependencies', []);
        if (! is_array($rows)) {
            $rows = [];
        }

        $normalized = $this->normalizeDependencyRows($w3app, $rows);
        $parentKey = W3appSchema::parentForeignKey();
        $this->assertDependencyGraph($w3app, $w3app->{$parentKey}, $normalized);

        $keepIds = [];
        foreach ($normalized as $row) {
            $record = W3appDependency::query()->updateOrCreate(
                [
                    'w3app_id' => $w3app->id,
                    'dependency_w3app_id' => $row['dependency_w3app_id'],
                    'dependency_type' => $row['dependency_type'],
                ],
                [
                    'minimum_version' => $row['minimum_version'],
                    'maximum_version' => $row['maximum_version'],
                    'notes' => $row['notes'],
                ]
            );
            $keepIds[] = $record->id;
        }

        W3appDependency::query()
            ->where('w3app_id', $w3app->id)
            ->when($keepIds !== [], fn ($q) => $q->whereNotIn('id', $keepIds), fn ($q) => $q)
            ->delete();
    }

    protected function syncInitialVersion(Request $request, W3app $w3app): void
    {
        if (filled($w3app->latestVersion?->package_file)) {
            return;
        }

        $version = $w3app->latestVersion ?? new W3appVersion(['w3app_id' => $w3app->id]);
        $previousReleaseStatus = $version->exists ? (int) $version->getOriginal('release_status') : null;
        $isDraft = $request->input('save_action') === 'draft'
            || $request->boolean('is_draft')
            || $request->boolean('is_wizard_draft');
        $version->fill([
            'version' => '1.0.0',
            'release_type' => 'major',
            'development_status' => 'L',
            // New versions start as Draft; an existing version keeps its status.
            'release_status' => $version->exists ? (int) $version->release_status : 2,
            'minimum_w3cms_version' => $request->input('minimum_w3cms_version'),
            'minimum_php_version' => $request->input('minimum_php_version'),
            'release_notes' => $request->input('release_notes'),
            'released_at' => $version->released_at ?: now(),
        ]);
        $version->w3app_id = $w3app->id;
        $version->save();
        SubmissionReviewQueue::syncIfVersionInReview($version, $previousReleaseStatus);
    }

    protected function syncMedia(Request $request, W3app $w3app, bool $allowPackageUpload = true): void
    {
        $dir = W3appStorage::appDir((int) $w3app->id);
        $updates = [];

        if ($request->hasFile('icon')) {
            $this->deletePublicPath($w3app->icon);
            $updates['icon'] = $this->storePublicFile($request->file('icon'), $dir, 'icon');
        }
        if ($request->hasFile('preview_image')) {
            $this->deletePublicPath($w3app->preview_image);
            $updates['preview_image'] = $this->storePublicFile($request->file('preview_image'), $dir, 'cover');
        }
        if ($updates !== []) {
            $w3app->update($updates);
        }

        $removeIds = array_map('intval', (array) $request->input('remove_screenshot_ids', []));
        if ($removeIds !== []) {
            $w3app->screenshotFiles()->whereIn('id', $removeIds)->get()->each(function (W3appFile $file) {
                $this->deletePublicPath($file->file);
                $file->delete();
            });
        }

        $shots = $request->file('screenshots', []);
        if ($shots instanceof UploadedFile) {
            $shots = [$shots];
        }
        foreach (is_array($shots) ? $shots : [] as $shot) {
            if (! $shot instanceof UploadedFile || ! $shot->isValid()) {
                continue;
            }
            $originalName = $shot->getClientOriginalName() ?: 'Screenshot';
            $size = $this->uploadedFileSize($shot);
            $path = $this->storePublicFile($shot, $dir.'/screenshots', 'shot');
            W3appFile::query()->create([
                'w3app_id' => $w3app->id,
                'w3app_version_id' => $w3app->latestVersion?->id,
                'title' => $originalName,
                'detail' => null,
                'file' => $path,
                'size' => $size ?? W3appStorage::size($path),
                'type' => 'screenshot',
            ]);
        }

        if ($allowPackageUpload && $request->hasFile('package_file') && ! filled($w3app->latestVersion?->package_file)) {
            $version = $w3app->latestVersion;
            if (! $version) {
                $isDraft = $request->input('save_action') === 'draft'
                    || $request->boolean('is_draft')
                    || $request->boolean('is_wizard_draft');
                $version = new W3appVersion([
                    'w3app_id' => $w3app->id,
                    'version' => '1.0.0',
                    'release_type' => 'major',
                    'development_status' => 'L',
                    'release_status' => 2,
                ]);
                $version->save();
            }
            $package = $request->file('package_file');
            $this->storeW3appPackage($w3app, $version, $package, W3appStorage::packagesDir((int) $w3app->id));
        }
    }

    protected function uploadedFileSize(?UploadedFile $file): ?int
    {
        if (! $file instanceof UploadedFile || ! $file->isValid()) {
            return null;
        }
        try {
            $size = $file->getSize();
        } catch (Throwable $e) {
            return null;
        }

        return $size ? (int) $size : null;
    }

    protected function storeW3appPackage(W3app $w3app, W3appVersion $version, UploadedFile $package, string $dir): void
    {
        $previous = $version->package_file;
        if (ModulePackageManifest::isModuleType($w3app->type)) {
            $corrected = ModulePackageManifest::correctUploadedPackage($package, $w3app->loadMissing('author'), $version);
            $stored = ModulePackageManifest::storeCorrectedPackage($corrected['path'], $dir);
            $version->package_file = $stored;
            $version->package_size = $corrected['size'];
            $version->checksum = $corrected['checksum'];
            $version->save();
            Cache::forget('appmanager.marketplace.published_version.'.$w3app->slug);
            if ($corrected['notes'] !== []) {
                request()->attributes->set('module_manifest_notes', $corrected['notes']);
            }
        } else {
            $packageSize = $this->uploadedFileSize($package);
            $stored = $this->storePublicFile($package, $dir, 'package');
            $version->package_file = $stored;
            $version->package_size = W3appStorage::size($stored) ?? $packageSize;
            $version->checksum = W3appStorage::checksum($stored);
            $version->save();
        }

        if ($previous && $previous !== $version->package_file) {
            $this->deletePublicPath($previous);
        }
    }

    protected function storePublicFile(UploadedFile $file, string $dir, string $basename): string
    {
        return W3appStorage::storeUpload($file, $dir, $basename);
    }

    protected function deletePublicPath(?string $path): void
    {
        W3appStorage::delete($path);
    }

    protected function deleteStoredFiles(W3app $w3app): void
    {
        $this->deletePublicPath($w3app->icon);
        $this->deletePublicPath($w3app->preview_image);
        foreach ($w3app->files as $file) {
            $this->deletePublicPath($file->file);
        }
        foreach ($w3app->versions as $version) {
            $this->deletePublicPath($version->package_file);
        }
        W3appStorage::deleteAppDirectory((int) $w3app->id);
    }

    protected function uniqueSlug(string $slug, string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($slug ?: $title) ?: 'w3app';
        $candidate = $base;
        $i = 1;
        while (
            W3app::query()
                ->where('slug', $candidate)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $candidate = $base.'-'.$i++;
        }

        return $candidate;
    }

    protected function uniqueCode(?int $ignoreId = null): string
    {
        return $this->nextSequentialCode($ignoreId, false);
    }

    protected function defaultFormDateTime(): string
    {
        return now()->timezone(config('app.timezone'))->format('Y-m-d H:i:s');
    }

    protected function codeExists(string $code, ?int $ignoreId = null): bool
    {
        return W3app::query()
            ->where('code', $code)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists();
    }

    protected function nextSequentialCode(?int $ignoreId = null, bool $lock = false): string
    {
        $query = W3app::query()->where('code', 'like', 'W3APP-%');
        if ($ignoreId) {
            $query->where('id', '!=', $ignoreId);
        }
        if ($lock) {
            $query->lockForUpdate();
        }

        $max = 0;
        foreach ($query->pluck('code') as $code) {
            if (preg_match('/^W3APP-(\d+)$/i', (string) $code, $matches)) {
                $max = max($max, (int) $matches[1]);
            }
        }

        $n = $max + 1;
        do {
            $width = max(3, strlen((string) $n));
            $candidate = 'W3APP-'.str_pad((string) $n, $width, '0', STR_PAD_LEFT);
            $n++;
        } while ($this->codeExists($candidate, $ignoreId));

        return $candidate;
    }

    protected function assignCreateCode(string $requested, bool $lock = false): string
    {
        $requested = trim($requested);
        if ($lock) {
            W3app::query()->where('code', 'like', 'W3APP-%')->lockForUpdate()->pluck('id');
        }
        if ($requested !== '' && ! $this->codeExists($requested)) {
            return $requested;
        }
        if ($requested === '' || preg_match('/^W3APP-\d+$/i', $requested)) {
            return $this->nextSequentialCode(null, $lock);
        }

        throw ValidationException::withMessages([
            'code' => [__('validation.unique', ['attribute' => 'code'])],
        ]);
    }

    protected function storeNewW3app(array $payload): W3app
    {
        $requested = trim((string) ($payload['code'] ?? ''));
        $attempts = 0;

        while ($attempts < 5) {
            try {
                return DB::transaction(function () use ($payload, $requested) {
                    $payload['code'] = $this->assignCreateCode($requested, true);

                    return W3app::query()->create($payload);
                });
            } catch (UniqueConstraintViolationException $e) {
                $attempts++;
                if ($requested !== '' && ! preg_match('/^W3APP-\d+$/i', $requested)) {
                    throw ValidationException::withMessages([
                        'code' => [__('validation.unique', ['attribute' => 'code'])],
                    ]);
                }
                $requested = '';
            }
        }

        throw ValidationException::withMessages([
            'code' => [__('validation.unique', ['attribute' => 'code'])],
        ]);
    }

    protected function normalizeTagString(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }
        $decoded = json_decode($value, true);
        if (is_array($decoded)) {
            $tags = collect($decoded)->map(function ($item) {
                if (is_array($item)) {
                    return trim((string) ($item['value'] ?? ''));
                }

                return trim((string) $item);
            })->filter()->values();

            return $tags->isEmpty() ? null : $tags->implode(',');
        }

        return $value;
    }

    protected function perPage(Request $request): int
    {
        $perPage = (int) $request->input('per_page', config('Reading.nodes_per_page', 10));

        return in_array($perPage, [10, 25, 50], true) ? $perPage : 10;
    }
}
