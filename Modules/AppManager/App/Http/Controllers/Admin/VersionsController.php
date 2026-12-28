<?php

namespace Modules\AppManager\App\Http\Controllers\Admin;

use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Modules\AppManager\App\Models\W3app;
use Modules\AppManager\App\Models\W3appVersion;
use Modules\AppManager\App\Support\ModulePackageManifest;
use Modules\AppManager\App\Support\SubmissionReviewQueue;
use Modules\AppManager\App\Support\W3appStorage;
use Throwable;

class VersionsController extends AdminController
{
    public function index(Request $request)
    {
        $page_title = __('appmanager::appmanager.title_versions_management');
        $page_tagline = __('appmanager::appmanager.tagline_versions');
        $breadcrumb_active = __('appmanager::appmanager.breadcrumb_versions');

        $versions = W3appVersion::query()
            ->with('w3app.author')
            ->when($request->filled('w3app_id'), function ($q) use ($request) {
                $q->where('w3app_id', $request->integer('w3app_id'));
            })
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = $request->input('q');
                $q->where(function ($inner) use ($term) {
                    $inner->where('version', 'like', '%'.$term.'%')
                        ->orWhere('release_notes', 'like', '%'.$term.'%')
                        ->orWhereHas('w3app', function ($w) use ($term) {
                            $w->where('title', 'like', '%'.$term.'%')
                                ->orWhere('code', 'like', '%'.$term.'%');
                        });
                });
            })
            ->when($request->filled('release_type'), function ($q) use ($request) {
                $q->where('release_type', $request->input('release_type'));
            })
            ->when($request->filled('development_status'), function ($q) use ($request) {
                $q->where('development_status', $request->input('development_status'));
            })
            ->when($request->filled('release_status'), function ($q) use ($request) {
                $q->where('release_status', $request->integer('release_status'));
            })
            ->when($this->parseFilterDate($request->input('released_from')), function ($q, $from) {
                $q->whereDate('released_at', '>=', $from);
            })
            ->when($this->parseFilterDate($request->input('released_to')), function ($q, $to) {
                $q->whereDate('released_at', '<=', $to);
            })
            ->orderByDesc('id')
            ->paginate(config('Reading.nodes_per_page', 10))
            ->withQueryString();

        $w3apps = W3app::query()->orderBy('title')->get(['id', 'title', 'code', 'icon']);

        return view('appmanager::admin.versions.index', compact(
            'page_title',
            'page_tagline',
            'breadcrumb_active',
            'versions',
            'w3apps',
        ));
    }

    public function create()
    {
        $page_title = __('appmanager::appmanager.title_add_version');
        $page_tagline = __('appmanager::appmanager.tagline_add_version');
        $breadcrumb_active = __('appmanager::appmanager.breadcrumb_add_version');
        $version = null;
        $w3apps = W3app::query()->orderBy('title')->get(['id', 'title', 'code']);

        return view('appmanager::admin.versions.form', compact(
            'page_title',
            'page_tagline',
            'breadcrumb_active',
            'version',
            'w3apps',
        ));
    }

    public function edit($id)
    {
        $version = W3appVersion::query()->with('w3app')->findOrFail($id);
        $page_title = __('appmanager::appmanager.title_edit_version');
        $page_tagline = __('appmanager::appmanager.tagline_edit_version');
        $breadcrumb_active = __('appmanager::appmanager.breadcrumb_edit_version');
        $w3apps = W3app::query()->orderBy('title')->get(['id', 'title', 'code']);

        return view('appmanager::admin.versions.form', compact(
            'page_title',
            'page_tagline',
            'breadcrumb_active',
            'version',
            'w3apps',
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateVersion($request);
        $version = W3appVersion::query()->create($data);
        try {
            $this->storePackageFile($request, $version);
        } catch (ValidationException $e) {
            $version->delete();
            throw $e;
        }
        $this->touchIfPublished($version->fresh());
        SubmissionReviewQueue::syncIfVersionInReview($version->fresh());

        return redirect()
            ->route('admin.appmanager.versions.index')
            ->with('success', $this->versionSavedMessage());
    }

    public function update(Request $request, $id): RedirectResponse
    {
        $version = W3appVersion::query()->with('w3app')->findOrFail($id);
        $previousReleaseStatus = (int) $version->release_status;
        $version->fill($this->validateVersion($request, $version));
        $publishedLeftUnchanged = false;
        try {
            if ($request->hasFile('package_file')) {
                $this->storePackageFile($request, $version);
            } elseif ($version->w3app && ModulePackageManifest::isModuleType($version->w3app->type)) {
                $sync = ModulePackageManifest::syncDraftPackages($version->w3app, $version);
                if ((int) $version->release_status === 1 || $sync['updated'] === 0) {
                    $version->save();
                }
                $publishedLeftUnchanged = $previousReleaseStatus === 1 && filled($version->getOriginal('package_file'));
            } else {
                $version->save();
            }
        } catch (ValidationException $e) {
            throw $e;
        }
        $this->touchIfPublished($version->fresh());
        SubmissionReviewQueue::syncIfVersionInReview($version->fresh(), $previousReleaseStatus);

        $redirect = redirect()
            ->route('admin.appmanager.versions.index')
            ->with('success', $this->versionSavedMessage());
        if ($publishedLeftUnchanged) {
            $redirect->with('info', 'Published package files were not rewritten. Upload a new package version to change a published module.json.');
        }

        return $redirect;
    }

    public function destroy(Request $request, $id): RedirectResponse
    {
        W3appVersion::query()->findOrFail($id)->delete();

        return redirect()
            ->route('admin.appmanager.versions.index')
            ->with('success', __('appmanager::appmanager.flash_version_deleted'));
    }

    protected function validateVersion(Request $request, ?W3appVersion $version = null): array
    {
        $w3appId = $request->input('w3app_id');
        $versionId = $version?->id;
        $hasExistingPackage = filled($version?->package_file);
        $versionNumber = '/^\d+(\.\d+)*$/';

        $request->merge([
            'minimum_w3cms_version' => $this->normalizeVersionNumber($request->input('minimum_w3cms_version')),
            'minimum_php_version' => $this->normalizeVersionNumber($request->input('minimum_php_version')),
            'version' => $this->normalizeVersionNumber($request->input('version')) ?? $request->input('version'),
        ]);

        $validated = $request->validate([
            'w3app_id' => 'required|exists:w3apps,id',
            'version' => [
                'required',
                'string',
                'max:50',
                'regex:'.$versionNumber,
                Rule::unique('w3app_versions', 'version')
                    ->where(fn ($q) => $q->where('w3app_id', $w3appId))
                    ->ignore($versionId),
            ],
            'release_type' => 'required|in:major,minor,patch',
            'development_status' => 'required|in:P,D,TM,L',
            'release_status' => 'required|integer|between:1,5',
            'minimum_w3cms_version' => ['required', 'string', 'max:50', 'regex:'.$versionNumber],
            'minimum_php_version' => ['required', 'string', 'max:50', 'regex:'.$versionNumber],
            'release_notes' => 'nullable|string|max:5000',
            'package_file' => ($hasExistingPackage ? 'nullable' : 'required').'|file|mimes:zip|max:512000',
            'checksum' => 'nullable|string|max:255',
            'release_date' => 'nullable|string|max:80',
        ], [
            'version.regex' => 'The version may only contain numbers and dots (for example 2.1.0).',
            'minimum_w3cms_version.regex' => 'The minimum W3CMS version may only contain numbers and dots (for example 3.0.0).',
            'minimum_php_version.regex' => 'The minimum PHP version may only contain numbers and dots (for example 8.1).',
        ], [
            'w3app_id' => 'W3App',
            'minimum_w3cms_version' => 'minimum W3CMS version',
            'minimum_php_version' => 'minimum PHP version',
            'package_file' => 'package file',
        ]);

        unset($validated['package_file'], $validated['package_size']);

        $validated['release_status'] = (int) $validated['release_status'];
        if ($request->input('save_action') === 'draft') {
            $validated['release_status'] = 2;
        }

        $validated['released_at'] = null;
        if ($request->filled('release_date')) {
            try {
                $validated['released_at'] = Carbon::parse($request->input('release_date'));
            } catch (Throwable $e) {
                throw ValidationException::withMessages([
                    'release_date' => ['Enter a valid release date.'],
                ]);
            }
        }
        unset($validated['release_date']);

        return $validated;
    }

    protected function normalizeVersionNumber(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        $value = preg_replace('/^[^\d]+/', '', $value) ?? '';
        $value = preg_replace('/[^\d.]+/', '', $value) ?? '';
        $value = trim($value, '.');

        return $value === '' ? null : $value;
    }

    protected function versionSavedMessage(): string
    {
        $message = __('appmanager::appmanager.flash_version_saved');
        $notes = (array) request()->attributes->get('module_manifest_notes', []);
        if ($notes !== []) {
            $message .= ' '.implode(' ', $notes);
        }

        return $message;
    }

    protected function touchIfPublished(?W3appVersion $version): void
    {
        if (! $version || (int) $version->release_status !== 1) {
            return;
        }
        if (! $version->released_at) {
            $version->released_at = now();
            $version->save();
        }
        $version->w3app?->touch();
    }

    protected function storePackageFile(Request $request, W3appVersion $version): void
    {
        if (! $request->hasFile('package_file')) {
            return;
        }

        $package = $request->file('package_file');
        if (! $package instanceof UploadedFile || ! $package->isValid()) {
            return;
        }

        $w3app = $version->w3app ?? W3app::query()->with('author')->find($version->w3app_id);
        $dir = W3appStorage::packagesDir((int) $version->w3app_id);
        $previous = $version->package_file;

        if ($w3app && ModulePackageManifest::isModuleType($w3app->type)) {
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
            $size = null;
            try {
                $size = $package->getSize();
            } catch (Throwable $e) {
                $size = null;
            }

            $stored = W3appStorage::storeUpload($package, $dir, 'package');

            $version->package_file = $stored;
            $version->package_size = W3appStorage::size($stored) ?? $size;
            if (! $request->filled('checksum')) {
                $version->checksum = W3appStorage::checksum($stored);
            }
            $version->save();
        }

        if ($previous && $previous !== $version->package_file && ! str_starts_with((string) $previous, 'http')) {
            W3appStorage::delete($previous);
        }
    }
}