<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'verified', 'permissions'])
    ->prefix('admin/app-manager')
    ->name('admin.')
    ->group(function () {

        Route::controller(DashboardController::class)->prefix('dashboard')->group(function () {
            Route::get('/', 'index')->name('appmanager.dashboard.index');
            Route::get('/index', 'index');
        });

        Route::controller(W3appsController::class)->prefix('w3apps')->group(function () {
            Route::get('/index', 'index')->name('appmanager.w3apps.index');
            Route::get('/create', 'create')->name('appmanager.w3apps.create');
            Route::post('/store', 'store')->name('appmanager.w3apps.store');
            Route::post('/wizard-step', 'saveWizardStep')->name('appmanager.w3apps.wizard_step');
            Route::post('/wizard-step/{id}', 'saveWizardStep')->name('appmanager.w3apps.wizard_step_update');
            Route::post('/wizard-draft', 'saveWizardDraft')->name('appmanager.w3apps.wizard_draft');
            Route::post('/wizard-draft/{id}', 'saveWizardDraft')->name('appmanager.w3apps.wizard_draft_update');
            Route::post('/wizard-complete/{id}', 'completeWizard')->name('appmanager.w3apps.wizard_complete');
            Route::get('/edit/{id}', 'edit')->name('appmanager.w3apps.edit');
            Route::post('/update/{id}', 'update')->name('appmanager.w3apps.update');
            Route::get('/view/{id}', 'view')->name('appmanager.w3apps.view');
            Route::get('/destroy/{id}', 'destroy')->name('appmanager.w3apps.destroy');
        });

        Route::controller(ModulesController::class)->prefix('modules')->group(function () {
            Route::get('/index', 'index')->name('appmanager.modules.index');
        });

        Route::controller(ThemesController::class)->prefix('themes')->group(function () {
            Route::get('/index', 'index')->name('appmanager.themes.index');
        });

        Route::controller(VersionsController::class)->prefix('versions')->group(function () {
            Route::get('/index', 'index')->name('appmanager.versions.index');
            Route::get('/create', 'create')->name('appmanager.versions.create');
            Route::post('/store', 'store')->name('appmanager.versions.store');
            Route::get('/edit/{id}', 'edit')->name('appmanager.versions.edit');
            Route::post('/update/{id}', 'update')->name('appmanager.versions.update');
            Route::get('/destroy/{id}', 'destroy')->name('appmanager.versions.destroy');
        });

        Route::controller(AssetsController::class)->prefix('assets')->group(function () {
            Route::get('/index', 'index')->name('appmanager.assets.index');
            Route::post('/store', 'store')->name('appmanager.assets.store');
            Route::post('/update/{id}', 'update')->name('appmanager.assets.update');
            Route::get('/destroy/{id}', 'destroy')->name('appmanager.assets.destroy');
        });

        Route::controller(CategoriesController::class)->prefix('categories')->group(function () {
            Route::get('/index', 'index')->name('appmanager.categories.index');
            Route::post('/store', 'store')->name('appmanager.categories.store');
            Route::match(['post', 'put'], '/update/{id}', 'update')->name('appmanager.categories.update');
            Route::get('/destroy/{id}', 'destroy')->name('appmanager.categories.destroy');
        });

        Route::controller(AuthorsController::class)->prefix('authors')->group(function () {
            Route::get('/index', 'index')->name('appmanager.authors.index');
            Route::get('/verification', 'verification')->name('appmanager.authors.verification');
            Route::post('/store', 'store')->name('appmanager.authors.store');
            Route::match(['post', 'put'], '/update/{id}', 'update')->name('appmanager.authors.update');
            Route::get('/destroy/{id}', 'destroy')->name('appmanager.authors.destroy');
            Route::post('/update-verification/{id}', 'updateVerification')->name('appmanager.authors.update_verification');
        });

        Route::controller(SubmissionsController::class)->prefix('submissions')->group(function () {
            Route::get('/dashboard', 'dashboard')->name('appmanager.submissions.dashboard');
            Route::get('/pending', 'pending')->name('appmanager.submissions.pending');
            Route::get('/history', 'history')->name('appmanager.submissions.history');
            Route::get('/view/{id}', 'view')->name('appmanager.submissions.view');
            Route::post('/update/{id}', 'update')->name('appmanager.submissions.update');
        });

        Route::controller(ReviewsController::class)->prefix('reviews')->group(function () {
            Route::get('/index', 'index')->name('appmanager.reviews.index');
            Route::post('/update/{id}', 'update')->name('appmanager.reviews.update');
            Route::get('/destroy/{id}', 'destroy')->name('appmanager.reviews.destroy');
        });

        Route::controller(DownloadsController::class)->prefix('downloads')->group(function () {
            Route::get('/analytics', 'analytics')->name('appmanager.downloads.analytics');
            Route::get('/analytics/export', 'exportAnalytics')->name('appmanager.downloads.analytics_export');
            Route::get('/history', 'history')->name('appmanager.downloads.history');
            Route::get('/installations', 'installations')->name('appmanager.downloads.installations');
        });

        Route::controller(ThemePresetsController::class)->prefix('theme-presets')->group(function () {
            Route::get('/index', 'index')->name('appmanager.theme_presets.index');
            Route::post('/store', 'store')->name('appmanager.theme_presets.store');
            Route::post('/update/{id}', 'update')->name('appmanager.theme_presets.update');
            Route::get('/destroy/{id}', 'destroy')->name('appmanager.theme_presets.destroy');
        });

    });