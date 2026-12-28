<?php

namespace Modules\AppManager\App\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\AppManager\App\Http\Controllers\Admin\Concerns\StoresPublicUploads;
use Modules\AppManager\App\Models\ThemePreset;
use Modules\AppManager\App\Models\W3app;
use Modules\AppManager\App\Models\W3appAuthor;
use Modules\AppManager\App\Support\W3appStorage;

class ThemePresetsController extends AdminController
{
    use StoresPublicUploads;

    public function index(Request $request)
    {
        $page_title = __('appmanager::appmanager.title_theme_presets');
        $page_tagline = __('appmanager::appmanager.tagline_theme_presets');
        $breadcrumb_active = __('appmanager::appmanager.breadcrumb_theme_presets');

        $presets = ThemePreset::query()
            ->with(['w3app.author'])
            ->when($request->filled('q'), fn ($q) => $q->where('title', 'like', '%'.$request->input('q').'%'))
            ->when($request->filled('title'), fn ($q) => $q->where('title', 'like', '%'.$request->input('title').'%'))
            ->when($request->filled('w3app_id'), fn ($q) => $q->where('w3app_id', $request->integer('w3app_id')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->when($request->filled('w3app_type'), function ($q) use ($request) {
                $q->whereHas('w3app', fn ($w) => $w->where('type', $request->input('w3app_type')));
            })
            ->when($request->filled('author_id'), function ($q) use ($request) {
                $q->whereHas('w3app', fn ($w) => $w->where('author_id', $request->integer('author_id')));
            })
            ->when($request->filled('technology_platform'), function ($q) use ($request) {
                $q->whereHas('w3app', fn ($w) => $w->where('technology_platform', $request->input('technology_platform')));
            })
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->paginate(config('Reading.nodes_per_page', 15))
            ->withQueryString();

        $themeW3apps = W3app::query()
            ->whereIn('type', ['T', 'A'])
            ->orderBy('title')
            ->get(['id', 'title', 'slug', 'type']);

        $authors = W3appAuthor::query()->orderBy('name')->get(['id', 'name', 'email']);

        return view('appmanager::admin.theme_presets.index', compact(
            'page_title',
            'page_tagline',
            'breadcrumb_active',
            'presets',
            'themeW3apps',
            'authors',
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'preview_file' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
            'preset_xml_file' => 'nullable|file|mimetypes:text/xml,application/xml,application/octet-stream|max:5120',
        ]);

        $data = $request->validate([
            'w3app_id' => 'required|exists:w3apps,id',
            'title' => 'required|string|max:191',
            'demo_link' => 'nullable|string|max:2048',
            'status' => 'nullable|string|max:30',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        $w3appId = (int) $data['w3app_id'];
        $dir = W3appStorage::presetsDir($w3appId);

        if ($request->hasFile('preview_file')) {
            $data['preview_image'] = $this->storePublicFile($request->file('preview_file'), $dir, 'preview');
        }

        if ($request->hasFile('preset_xml_file')) {
            $xml = @file_get_contents($request->file('preset_xml_file')->getRealPath());
            $data['preset_data_xml'] = $xml !== false ? $xml : null;
        }

        $data['status'] ??= 'active';
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        ThemePreset::query()->create($data);

        return redirect()->back()->with('success', __('appmanager::appmanager.flash_preset_saved'));
    }

    public function update(Request $request, $id): RedirectResponse
    {
        $preset = ThemePreset::query()->findOrFail($id);

        $request->validate([
            'preview_file' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
            'preset_xml_file' => 'nullable|file|mimetypes:text/xml,application/xml,application/octet-stream|max:5120',
        ]);

        $data = $request->validate([
            'title' => 'sometimes|string|max:191',
            'demo_link' => 'nullable|string|max:2048',
            'status' => 'nullable|string|max:30',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        $dir = W3appStorage::presetsDir((int) $preset->w3app_id);

        if ($request->hasFile('preview_file')) {
            $this->deletePublicPath($preset->preview_image);
            $data['preview_image'] = $this->storePublicFile($request->file('preview_file'), $dir, 'preview');
        }

        if ($request->hasFile('preset_xml_file')) {
            $xml = @file_get_contents($request->file('preset_xml_file')->getRealPath());
            if ($xml !== false) {
                $data['preset_data_xml'] = $xml;
            }
        }

        $preset->update($data);

        return redirect()->back()->with('success', __('appmanager::appmanager.flash_preset_saved'));
    }

    public function destroy(Request $request, $id): RedirectResponse
    {
        $preset = ThemePreset::query()->findOrFail($id);
        $this->deletePublicPath($preset->preview_image);
        $preset->delete();

        return redirect()->back()->with('success', __('appmanager::appmanager.flash_preset_deleted'));
    }
}