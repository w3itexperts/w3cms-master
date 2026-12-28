<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| App Manager — non-admin web routes
|--------------------------------------------------------------------------
|
| Legacy admin URLs may redirect here in a later phase. Admin UI uses
| routes/admin.php under prefix admin/app-manager.
|
*/

Route::redirect('admin/download-history', '/admin/app-manager/downloads/history')->name('legacy.admin.download_history');
Route::redirect('admin/download-history/reports', '/admin/app-manager/downloads/analytics')->name('legacy.admin.download_history.reports');