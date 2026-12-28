<?php

use Illuminate\Support\Facades\Route;
use Modules\AppManager\App\Http\Controllers\MarketplaceApiController;
use Modules\AppManager\App\Http\Controllers\MarketplaceEngagementController;

/*
|--------------------------------------------------------------------------
| App Manager — public marketplace API (legacy contract: /api/api/*)
|--------------------------------------------------------------------------
|
| Loaded under Laravel's "api" prefix by RouteServiceProvider → full paths
| match W3CMS Core constants (e.g. /api/api/themes).
|
*/

Route::get('/api/themes', [MarketplaceApiController::class, 'api_themes'])->name('appmanager.api.themes');
Route::get('/api/modules', [MarketplaceApiController::class, 'api_modules'])->name('appmanager.api.modules');
Route::get('/api/app_detail', [MarketplaceApiController::class, 'app_detail'])->name('appmanager.api.app_detail');
Route::post('/api/module_versions', [MarketplaceApiController::class, 'api_module_versions'])->name('appmanager.api.module_versions');
Route::get('/api/package/{slug}', [MarketplaceApiController::class, 'api_package'])->name('appmanager.api.package');
Route::post('/api/install_report', [MarketplaceApiController::class, 'api_install_report'])->name('appmanager.api.install_report');

Route::get('/api/package_like', [MarketplaceEngagementController::class, 'packageLikeStatus'])->name('appmanager.api.package_like.status');
Route::get('/api/package_rating_stats', [MarketplaceEngagementController::class, 'packageRatingStats'])->name('appmanager.api.package_rating_stats');
Route::get('/api/package_reviews', [MarketplaceEngagementController::class, 'packageReviews'])->name('appmanager.api.package_reviews');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/api/package_like', [MarketplaceEngagementController::class, 'updatePackageLike'])->name('appmanager.api.package_like.update');
    Route::post('/api/package_reviews', [MarketplaceEngagementController::class, 'submitPackageReview'])->name('appmanager.api.package_reviews.submit');
});