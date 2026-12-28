<?php

namespace Modules\AppManager\App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Throwable;

abstract class AdminController extends Controller
{
    protected function notImplemented(Request $request): RedirectResponse
    {
        return redirect()->back()->with('info', __('appmanager::appmanager.phase1_not_implemented'));
    }

    protected function parseFilterDate(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        try {
            return Carbon::parse($value)->toDateString();
        } catch (Throwable $e) {
            return null;
        }
    }
}