<?php

namespace Modules\AppManager\App\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Modules\AppManager\App\Models\W3app;
use Modules\AppManager\App\Models\W3appAuthor;

class ModulesController extends AdminController
{
    public function index(Request $request)
    {
        $page_title = __('appmanager::appmanager.title_modules');
        $page_tagline = __('appmanager::appmanager.tagline_modules');
        $listTitle = __('appmanager::appmanager.title_modules');

        $perPage = (int) $request->input('per_page', config('Reading.nodes_per_page', 10));
        if (! in_array($perPage, [10, 25, 50], true)) {
            $perPage = 10;
        }

        $w3apps = W3app::query()
            ->catalog($request)
            ->where('type', 'M')
            ->paginate($perPage)
            ->withQueryString();

        $authors = W3appAuthor::query()->orderBy('name')->get(['id', 'name', 'email']);

        return view('appmanager::admin.w3apps.modules', compact(
            'page_title',
            'page_tagline',
            'listTitle',
            'w3apps',
            'authors',
            'perPage',
        ));
    }
}
