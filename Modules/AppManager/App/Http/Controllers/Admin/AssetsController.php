<?php

namespace Modules\AppManager\App\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Modules\AppManager\App\Http\Controllers\Admin\Concerns\StoresPublicUploads;
use Modules\AppManager\App\Models\W3app;
use Modules\AppManager\App\Models\W3appFile;
use Modules\AppManager\App\Support\W3appStorage;

class AssetsController extends AdminController
{
    use StoresPublicUploads;
    /**
     * Supporting files are stored on the public disk, so only these types are
     * accepted. The extension and the detected content type must both match.
     * SVG is left out on purpose: it can carry script and is not sanitised.
     */
    private const ASSET_FILE_RULES = [
        'file',
        'max:512000',
        'extensions:pdf,doc,docx,xls,xlsx,ppt,pptx,png,jpg,jpeg,gif,webp,mp4,zip',
        'mimetypes:application/pdf,application/msword,application/vnd.ms-excel,application/vnd.ms-powerpoint,application/vnd.ms-office,application/CDFV2,application/x-ole-storage,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.openxmlformats-officedocument.presentationml.presentation,application/zip,application/x-zip-compressed,image/png,image/jpeg,image/gif,image/webp,video/mp4',
    ];

    public function index(Request $request)
    {
        $page_title = __('appmanager::appmanager.title_assets_library');
        $page_tagline = __('appmanager::appmanager.tagline_assets');
        $breadcrumb_active = __('appmanager::appmanager.breadcrumb_assets');

        $fileTypes = config('appmanager.file_types', []);

        $assets = W3appFile::query()
            ->with(['w3app', 'version'])
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = $request->input('q');
                $q->where(function ($inner) use ($term) {
                    $inner->where('title', 'like', '%'.$term.'%')
                        ->orWhere('detail', 'like', '%'.$term.'%')
                        ->orWhere('file', 'like', '%'.$term.'%');
                });
            })
            ->when($request->filled('type'), function ($q) use ($request) {
                $q->where('type', $request->input('type'));
            })
            ->when($request->filled('w3app_id'), function ($q) use ($request) {
                $q->where('w3app_id', $request->integer('w3app_id'));
            })
            ->when($this->parseFilterDate($request->input('from')), function ($q, $from) {
                $q->whereDate('created_at', '>=', $from);
            })
            ->when($this->parseFilterDate($request->input('to')), function ($q, $to) {
                $q->whereDate('created_at', '<=', $to);
            })
            ->orderByDesc('id')
            ->paginate(config('Reading.nodes_per_page', 20))
            ->withQueryString();

        $w3apps = W3app::query()->orderBy('title')->get(['id', 'title', 'code']);

        return view('appmanager::admin.assets.index', compact(
            'page_title',
            'page_tagline',
            'breadcrumb_active',
            'assets',
            'w3apps',
            'fileTypes',
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'w3app_id' => 'required|exists:w3apps,id',
            'w3app_version_id' => 'nullable|exists:w3app_versions,id',
            'title' => 'required|string|max:255',
            'asset_file' => array_merge(['required'], self::ASSET_FILE_RULES),
            'type' => ['required', 'string', Rule::in(W3appFile::typeKeys())],
            'detail' => 'nullable|string',
        ]);

        $uploaded = $request->file('asset_file');
        $dir = W3appStorage::assetsDir($request->integer('w3app_id'));
        $path = $this->storePublicFile($uploaded, $dir, 'asset');

        W3appFile::query()->create([
            'w3app_id' => $data['w3app_id'],
            'w3app_version_id' => $data['w3app_version_id'] ?? null,
            'title' => $data['title'],
            'detail' => $data['detail'] ?? null,
            'file' => $path,
            'size' => $uploaded->getSize() ?: null,
            'type' => $data['type'],
        ]);

        return redirect()->back()->with('success', __('appmanager::appmanager.flash_asset_saved'));
    }

    public function update(Request $request, $id): RedirectResponse
    {
        $file = W3appFile::query()->findOrFail($id);
        $data = $request->validate([
            'title' => 'sometimes|string|max:255',
            'asset_file' => array_merge(['sometimes'], self::ASSET_FILE_RULES),
            'type' => ['nullable', 'string', Rule::in(W3appFile::typeKeys())],
            'detail' => 'nullable|string',
        ]);
        $updates = [
            'title' => $data['title'] ?? $file->title,
            'detail' => array_key_exists('detail', $data) ? $data['detail'] : $file->detail,
        ];
        if (! empty($data['type'])) {
            $updates['type'] = $data['type'];
        }
        if ($request->hasFile('asset_file')) {
            $this->deletePublicPath($file->file);
            $uploaded = $request->file('asset_file');
            $dir = W3appStorage::assetsDir((int) $file->w3app_id);
            $updates['file'] = $this->storePublicFile($uploaded, $dir, 'asset');
            $updates['size'] = $uploaded->getSize() ?: null;
        }
        $file->update($updates);

        return redirect()->back()->with('success', __('appmanager::appmanager.flash_asset_saved'));
    }

    public function destroy(Request $request, $id): RedirectResponse
    {
        $file = W3appFile::query()->findOrFail($id);
        $this->deletePublicPath($file->file);
        $file->delete();

        return redirect()->back()->with('success', __('appmanager::appmanager.flash_asset_deleted'));
    }
}
