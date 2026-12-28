<?php

namespace Modules\AppManager\App\Http\Controllers\Admin;

use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Modules\AppManager\App\Models\W3app;
use Modules\AppManager\App\Models\W3appAuthor;
use Modules\AppManager\App\Models\W3appDownload;
use Modules\AppManager\App\Models\W3appUserReview;
use Modules\AppManager\App\Support\AuthorUserAccount;
use Modules\AppManager\App\Support\W3appStorage;
use Throwable;

class AuthorsController extends AdminController
{
    public function index(Request $request): View
    {
        $authors = $this->authorListing($request);

        if ($request->ajax()) {
            return view('appmanager::admin.authors.partials.listing', compact('authors'));
        }

        return view('appmanager::admin.authors.index', [
            'page_title' => __('appmanager::appmanager.title_authors'),
            'page_tagline' => __('appmanager::appmanager.tagline_authors'),
            'breadcrumb_active' => __('appmanager::appmanager.breadcrumb_authors'),
            'authors' => $authors,
            'stats' => $this->authorStats(),
        ]);
    }

    public function verification(Request $request)
    {
        $page_title = __('appmanager::appmanager.title_author_verification');
        $page_tagline = __('appmanager::appmanager.tagline_author_verification');
        $breadcrumb_active = __('appmanager::appmanager.breadcrumb_author_verification');

        $authors = W3appAuthor::query()
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = $request->input('q');
                $q->where(function ($inner) use ($term) {
                    $inner->where('name', 'like', '%'.$term.'%')
                        ->orWhere('email', 'like', '%'.$term.'%')
                        ->orWhere('company', 'like', '%'.$term.'%');
                });
            })
            ->when($request->filled('verification_status'), function ($q) use ($request) {
                $q->where('verification_status', $request->input('verification_status'));
            }, function ($q) {
                $q->whereIn('verification_status', ['pending', 'rejected']);
            })
            ->orderByDesc('id')
            ->paginate(config('Reading.nodes_per_page', 10))
            ->withQueryString();

        $stats = [
            'total' => W3appAuthor::query()->count(),
            'verified' => W3appAuthor::query()->where('verification_status', 'verified')->count(),
            'pending' => W3appAuthor::query()->where('verification_status', 'pending')->count(),
            'rejected' => W3appAuthor::query()->where('verification_status', 'rejected')->count(),
        ];

        return view('appmanager::admin.authors.verification', compact(
            'page_title',
            'page_tagline',
            'breadcrumb_active',
            'authors',
            'stats',
        ));
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        try {
            $this->persistAuthorAccount($request);
        } catch (ValidationException $e) {
            throw $e;
        } catch (QueryException $e) {
            return $this->authorFailure($request, $e->getMessage());
        } catch (Throwable $e) {
            return $this->authorFailure($request, $e->getMessage());
        }

        return $this->authorSuccess($request, __('appmanager::appmanager.flash_author_saved'));
    }

    public function update(Request $request, $id): JsonResponse|RedirectResponse
    {
        $author = W3appAuthor::query()->with('user')->find($id);
        if (! $author) {
            return $this->authorFailure($request, __('Author not found.'), 404);
        }

        try {
            $this->persistAuthorAccount($request, $author);
        } catch (ValidationException $e) {
            throw $e;
        } catch (QueryException $e) {
            return $this->authorFailure($request, $e->getMessage());
        } catch (Throwable $e) {
            return $this->authorFailure($request, $e->getMessage());
        }

        return $this->authorSuccess($request, __('appmanager::appmanager.flash_author_saved'));
    }

    public function destroy(Request $request, $id): JsonResponse|RedirectResponse
    {
        $author = W3appAuthor::query()->find($id);
        if (! $author) {
            return $this->authorFailure($request, __('Author not found.'), 404);
        }
        if ($author->w3apps()->exists()) {
            return $this->authorFailure($request, __('appmanager::appmanager.flash_author_has_w3apps'));
        }

        try {
            $avatar = $author->avatar;
            $author->delete();
            if ($avatar) {
                W3appStorage::delete($avatar);
            }
        } catch (QueryException $e) {
            return $this->authorFailure($request, $e->getMessage());
        }

        return $this->authorSuccess($request, __('appmanager::appmanager.flash_author_deleted'));
    }

    public function updateVerification(Request $request, $id): RedirectResponse
    {
        $author = W3appAuthor::query()->findOrFail($id);
        $request->validate([
            'verification_status' => 'required|in:pending,verified,rejected',
        ]);
        $author->update(['verification_status' => $request->input('verification_status')]);

        return redirect()
            ->route('admin.appmanager.authors.verification')
            ->with('success', __('appmanager::appmanager.flash_author_verification_updated'));
    }

    protected function validateAuthor(Request $request, ?W3appAuthor $author = null): array
    {
        return $this->validatedAuthor($request, $author);
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedAuthor(Request $request, ?W3appAuthor $author = null): array
    {
        $creating = $author === null;
        $userId = $author?->user_id;

        $rules = [
            'name' => 'required|string|max:191',
            'email' => [
                'required',
                'email',
                'max:191',
                Rule::unique('users', 'email')->ignore($userId),
                Rule::unique('w3app_authors', 'email')->ignore($author?->id),
            ],
            'password' => $creating
                ? ['required', 'confirmed', Password::min(8)]
                : ['nullable', 'confirmed', Password::min(8)],
            'password_confirmation' => $creating ? 'required' : 'nullable',
            'website' => 'nullable|string|max:2048',
            'company' => 'nullable|string|max:191',
            'bio' => 'nullable|string|max:500',
            'author_type' => 'required|in:individual,company,w3cms',
            'verification_status' => 'nullable|in:pending,verified,rejected',
            'status' => 'required|in:active,inactive',
            'avatar_file' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ];

        $validated = $request->validate($rules);
        unset($validated['avatar_file'], $validated['password'], $validated['password_confirmation'], $validated['user_id']);
        $validated['verification_status'] ??= $author?->verification_status ?? 'pending';

        return $validated;
    }

    private function persistAuthorAccount(Request $request, ?W3appAuthor $author = null): W3appAuthor
    {
        $request->request->remove('user_id');
        $validated = $this->validatedAuthor($request, $author);
        $oldAvatar = $author?->avatar;
        $newAvatar = null;

        if ($request->hasFile('avatar_file')) {
            $newAvatar = W3appStorage::storeUpload(
                $request->file('avatar_file'),
                W3appStorage::ROOT.'/authors',
                'avatar'
            );
        }

        try {
            $saved = DB::transaction(function () use ($request, $author, $validated, $newAvatar) {
                if ($author) {
                    $user = $author->user;
                    if (! $user) {
                        throw ValidationException::withMessages([
                            'email' => __('appmanager::appmanager.author_user_missing'),
                        ]);
                    }
                    AuthorUserAccount::updateUser(
                        $user,
                        $validated['name'],
                        $validated['email'],
                        $request->input('password')
                    );
                    $validated['user_id'] = $user->id;
                    if ($newAvatar) {
                        $validated['avatar'] = $newAvatar;
                    }
                    $author->update($validated);

                    return $author->refresh();
                }

                $user = AuthorUserAccount::createUser(
                    $validated['name'],
                    $validated['email'],
                    (string) $request->input('password')
                );
                $validated['user_id'] = $user->id;
                if ($newAvatar) {
                    $validated['avatar'] = $newAvatar;
                }

                return W3appAuthor::query()->create($validated);
            });
        } catch (Throwable $e) {
            if ($newAvatar) {
                W3appStorage::delete($newAvatar);
            }
            throw $e;
        }

        if ($newAvatar && $oldAvatar && $oldAvatar !== $newAvatar) {
            W3appStorage::delete($oldAvatar);
        }

        return $saved;
    }

    private function authorListing(Request $request)
    {
        $query = W3appAuthor::query()
            ->withCount('w3apps')
            ->addSelect([
                'downloads_count' => W3appDownload::query()
                    ->selectRaw('count(w3app_downloads.id)')
                    ->join('w3apps', 'w3apps.id', '=', 'w3app_downloads.w3app_id')
                    ->whereColumn('w3apps.author_id', 'w3app_authors.id'),
                'avg_rating' => W3appUserReview::query()
                    ->selectRaw('coalesce(avg(w3app_user_reviews.rating), 0)')
                    ->join('w3apps', 'w3apps.id', '=', 'w3app_user_reviews.w3app_id')
                    ->whereColumn('w3apps.author_id', 'w3app_authors.id'),
            ]);

        if ($request->filled('q')) {
            $term = $request->input('q');
            $query->where(function ($q) use ($term) {
                $q->where('name', 'like', '%'.$term.'%')
                    ->orWhere('email', 'like', '%'.$term.'%')
                    ->orWhere('company', 'like', '%'.$term.'%');
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('author_type')) {
            $query->where('author_type', $request->input('author_type'));
        }

        $sort = $request->input('sort', 'newest');
        match ($sort) {
            'oldest' => $query->orderBy('id'),
            'name' => $query->orderBy('name'),
            'apps' => $query->orderByDesc('w3apps_count'),
            default => $query->orderByDesc('id'),
        };

        return $query->paginate(config('Reading.nodes_per_page', 10))->withQueryString();
    }

    /**
     * @return array{total: int, active: int, inactive: int, w3apps: int}
     */
    private function authorStats(): array
    {
        return [
            'total' => W3appAuthor::query()->count(),
            'active' => W3appAuthor::query()->where('status', 'active')->count(),
            'inactive' => W3appAuthor::query()->where('status', '!=', 'active')->count(),
            'w3apps' => W3app::query()->count(),
        ];
    }

    private function authorSuccess(Request $request, string $message): JsonResponse|RedirectResponse
    {
        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'stats_html' => view('appmanager::admin.authors.partials.stats', [
                    'stats' => $this->authorStats(),
                ])->render(),
            ]);
        }

        return redirect()
            ->route('admin.appmanager.authors.index')
            ->with('success', $message);
    }

    private function authorFailure(Request $request, string $message, int $status = 422): JsonResponse|RedirectResponse
    {
        if ($request->ajax()) {
            return response()->json([
                'success' => false,
                'message' => $message,
            ], $status);
        }

        return redirect()->back()->with('error', $message)->withInput();
    }
}