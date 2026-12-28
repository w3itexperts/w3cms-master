<?php

namespace Modules\AppManager\App\Http\Controllers\Admin;

use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Modules\AppManager\App\Http\Controllers\Admin\Concerns\StoresPublicUploads;
use Modules\AppManager\App\Models\W3appCategory;
use Modules\AppManager\App\Support\W3appStorage;

class CategoriesController extends AdminController
{
    use StoresPublicUploads;

    public function index(Request $request): View
    {
        $listing = $this->listingData($request);

        if ($request->ajax()) {
            return view('appmanager::admin.categories.partials.listing', $listing);
        }

        return view('appmanager::admin.categories.index', array_merge($listing, [
            'page_title' => __('appmanager::appmanager.title_categories'),
            'page_tagline' => __('appmanager::appmanager.tagline_categories'),
            'breadcrumb_active' => __('appmanager::appmanager.breadcrumb_categories'),
            'parentOptions' => $this->parentOptions(),
        ]));
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        try {
            $data = $this->validateCategory($request);
            if ($request->hasFile('icon_file')) {
                $data['icon'] = $this->storePublicFile(
                    $request->file('icon_file'),
                    W3appStorage::categoriesDir(),
                    'cat-icon'
                );
            }
            $this->createCategory($data);
        } catch (ValidationException $e) {
            throw $e;
        } catch (QueryException $e) {
            return $this->categoryFailure($request, $e->getMessage());
        }

        return $this->categorySuccess($request, __('appmanager::appmanager.flash_category_saved'));
    }

    public function update(Request $request, $id): JsonResponse|RedirectResponse
    {
        $category = W3appCategory::query()->find($id);
        if (! $category) {
            return $this->categoryFailure($request, __('Category not found.'), 404);
        }

        try {
            $data = $this->validateCategory($request, $category);
            if ($request->hasFile('icon_file')) {
                $this->deletePublicPath($category->icon);
                $data['icon'] = $this->storePublicFile(
                    $request->file('icon_file'),
                    W3appStorage::categoriesDir(),
                    'cat-icon'
                );
            }
            $category->update($data);
        } catch (ValidationException $e) {
            throw $e;
        } catch (QueryException $e) {
            return $this->categoryFailure($request, $e->getMessage());
        }

        return $this->categorySuccess($request, __('appmanager::appmanager.flash_category_saved'));
    }

    public function destroy(Request $request, $id): JsonResponse|RedirectResponse
    {
        $category = W3appCategory::query()->find($id);
        if (! $category) {
            return $this->categoryFailure($request, __('Category not found.'), 404);
        }

        try {
            $this->deletePublicPath($category->icon);
            $category->delete();
        } catch (QueryException $e) {
            return $this->categoryFailure($request, $e->getMessage());
        }

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => __('appmanager::appmanager.flash_category_deleted'),
                'parents_html' => $this->parentOptionsHtml(),
            ]);
        }

        return redirect()->back()->with('success', __('appmanager::appmanager.flash_category_deleted'));
    }

    /**
     * @return array<string, mixed>
     */
    private function listingData(Request $request): array
    {
        $perPage = (int) $request->input('per_page', config('Reading.nodes_per_page', 20));
        $allCategories = W3appCategory::query()
            ->withCount('w3apps')
            ->orderBy('sort_order')
            ->orderBy('title')
            ->get();
        $ordered = $this->hierarchyOrder($allCategories);
        $visible = $ordered->filter(function (W3appCategory $category) use ($request) {
            if ($request->filled('q')) {
                $term = mb_strtolower((string) $request->input('q'));
                $haystack = mb_strtolower($category->title.' '.$category->code.' '.$category->slug);
                if (! str_contains($haystack, $term)) {
                    return false;
                }
            }
            if ($request->filled('status') && $category->status !== $request->input('status')) {
                return false;
            }
            if ($request->filled('scope') && $category->category_scope !== $request->input('scope')) {
                return false;
            }

            return true;
        })->values();

        $page = LengthAwarePaginator::resolveCurrentPage();
        $categories = new LengthAwarePaginator(
            $visible->forPage($page, $perPage)->values(),
            $visible->count(),
            $perPage,
            $page,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );

        $byId = $allCategories->keyBy('id');
        $depthById = [];
        foreach ($byId as $id => $cat) {
            $depth = 0;
            $current = $cat;
            $guard = 0;
            $seen = [];
            while ($current->parent_id && isset($byId[$current->parent_id]) && $guard < 32) {
                $parentId = (int) $current->parent_id;
                if (isset($seen[$parentId])) {
                    break;
                }
                $seen[$parentId] = true;
                $depth++;
                $current = $byId[$parentId];
                $guard++;
            }
            $depthById[$id] = $depth;
        }

        return [
            'categories' => $categories,
            'perPage' => $perPage,
            'depthById' => $depthById,
            'parentIdsWithChildren' => $allCategories
                ->pluck('parent_id')
                ->filter()
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all(),
        ];
    }

    /**
     * Depth-first order from the parent_id values just loaded.
     * Siblings stay in sort_order, then title.
     *
     * @param  Collection<int, W3appCategory>  $categories
     * @return Collection<int, W3appCategory>
     */
    private function hierarchyOrder(Collection $categories): Collection
    {
        $byParent = [];
        foreach ($categories as $category) {
            $byParent[(int) ($category->parent_id ?? 0)][] = $category;
        }
        foreach ($byParent as &$siblings) {
            usort($siblings, function (W3appCategory $a, W3appCategory $b) {
                $sort = ((int) $a->sort_order) <=> ((int) $b->sort_order);
                if ($sort !== 0) {
                    return $sort;
                }

                return strcasecmp((string) $a->title, (string) $b->title);
            });
        }
        unset($siblings);

        $ordered = collect();
        $seen = [];
        $walk = function (int $parentId) use (&$walk, &$byParent, &$ordered, &$seen): void {
            foreach ($byParent[$parentId] ?? [] as $category) {
                $id = (int) $category->id;
                if (isset($seen[$id])) {
                    continue;
                }
                $seen[$id] = true;
                $ordered->push($category);
                $walk($id);
            }
        };
        $walk(0);

        foreach ($categories as $category) {
            $id = (int) $category->id;
            if (! isset($seen[$id])) {
                $seen[$id] = true;
                $ordered->push($category);
                $walk($id);
            }
        }

        return $ordered;
    }

    private function parentOptions()
    {
        return W3appCategory::query()->orderBy('title')->get(['id', 'title']);
    }

    private function parentOptionsHtml(): string
    {
        return view('appmanager::admin.categories.partials.parent_options', [
            'parentOptions' => $this->parentOptions(),
        ])->render();
    }

    private function categorySuccess(Request $request, string $message): JsonResponse|RedirectResponse
    {
        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'parents_html' => $this->parentOptionsHtml(),
            ]);
        }

        return redirect()->back()->with('success', $message);
    }

    private function categoryFailure(Request $request, string $message, int $status = 422): JsonResponse|RedirectResponse
    {
        if ($request->ajax()) {
            return response()->json([
                'success' => false,
                'message' => $message,
            ], $status);
        }

        return redirect()->back()->with('error', $message)->withInput();
    }

    /**
     * @return array<string, mixed>
     */
    protected function validateCategory(Request $request, ?W3appCategory $category = null): array
    {
        $id = $category?->id;
        $request->offsetUnset('code');
        $request->merge([
            'slug' => Str::slug((string) $request->input('slug')),
        ]);

        $validated = $request->validate([
            'icon_file' => 'nullable|file|mimes:png,svg|max:512',
            'parent_id' => [
                'nullable',
                'integer',
                Rule::exists('w3app_categories', 'id'),
            ],
            'title' => 'required|string|max:191',
            'slug' => [
                'required',
                'string',
                'max:191',
                Rule::unique('w3app_categories', 'slug')->ignore($id),
            ],
            'category_scope' => 'nullable|in:ALL,A,T,M,S',
            'description' => 'nullable|string|max:500',
            'sort_order' => 'nullable|integer|min:0',
            'status' => 'nullable|in:active,inactive',
        ]);

        $this->assertParentAllowed($category, $validated['parent_id'] ?? null);
        unset($validated['icon_file']);

        $validated['slug'] = Str::slug($validated['slug']);
        $validated['sort_order'] = (int) ($validated['sort_order'] ?? 0);
        $validated['status'] ??= 'active';
        $validated['category_scope'] = $validated['category_scope'] ?? 'ALL';
        $validated['parent_id'] = $validated['parent_id'] ?? null;
        unset($validated['code']);

        return $validated;
    }

    /**
     * Assign the next CAT-### code. Submitted codes are ignored.
     * Existing codes are never rewritten.
     *
     * @param  array<string, mixed>  $data
     */
    private function createCategory(array $data): W3appCategory
    {
        $attempts = 0;
        while ($attempts < 5) {
            $attempts++;
            try {
                return DB::transaction(function () use ($data) {
                    $data['code'] = $this->nextCategoryCode();

                    return W3appCategory::query()->create($data);
                });
            } catch (QueryException $e) {
                $sqlState = (string) ($e->errorInfo[0] ?? '');
                $driverCode = (int) ($e->errorInfo[1] ?? 0);
                if ($sqlState === '23000' && $driverCode === 1062 && $attempts < 5) {
                    continue;
                }
                throw $e;
            }
        }

        throw ValidationException::withMessages([
            'title' => __('The category could not be saved. Try again.'),
        ]);
    }

    private function nextCategoryCode(): string
    {
        $max = 0;
        foreach (W3appCategory::query()->lockForUpdate()->pluck('code') as $code) {
            if (preg_match('/^CAT-(\d+)$/', (string) $code, $matches)) {
                $max = max($max, (int) $matches[1]);
            }
        }

        return 'CAT-'.str_pad((string) ($max + 1), 3, '0', STR_PAD_LEFT);
    }

    private function assertParentAllowed(?W3appCategory $category, $parentId): void
    {
        if (! $category || ! $parentId) {
            return;
        }

        if ((int) $parentId === (int) $category->id) {
            throw ValidationException::withMessages([
                'parent_id' => __('A category cannot be its own parent.'),
            ]);
        }

        $currentId = (int) $parentId;
        $guard = 0;
        while ($currentId && $guard < 32) {
            if ($currentId === (int) $category->id) {
                throw ValidationException::withMessages([
                    'parent_id' => __('A category cannot be moved under its own subcategory.'),
                ]);
            }
            $currentId = (int) W3appCategory::query()->whereKey($currentId)->value('parent_id');
            $guard++;
        }
    }
}
