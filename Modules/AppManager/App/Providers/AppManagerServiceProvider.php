<?php

namespace Modules\AppManager\App\Providers;

use App\Models\User;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Database\QueryException;
use Illuminate\Routing\Events\RouteMatched;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\File;
use Illuminate\Support\ServiceProvider;
use Modules\AppManager\App\Console\MigrateW3appUploadsCommand;
use Modules\AppManager\App\Http\Middleware\PreventAuthorUserDeletion;
use Modules\AppManager\App\Models\W3appAuthor;
use Modules\AppManager\App\Observers\UserAuthorAccountObserver;
use Modules\AppManager\App\Observers\W3appAuthorObserver;
use Modules\AppManager\App\Support\W3appStorage;

class AppManagerServiceProvider extends ServiceProvider
{
    protected string $moduleName = 'AppManager';

    protected string $moduleNameLower = 'appmanager';

    /**
     * Boot the application events.
     */
    public function boot(): void
    {
        $this->registerCommands();
        $this->registerCommandSchedules();
        $this->registerTranslations();
        $this->registerConfig();
        $this->registerViews();
        $this->loadMigrationsFrom(module_path($this->moduleName, 'Database/migrations'));
        $this->registerAuthorUserIntegration();

        $link = public_path('modules/appmanager');
        $target = module_path($this->moduleName, 'resources/assets');

        File::ensureDirectoryExists(dirname($link));

        if (! File::exists($link) && ! is_link($link)) {
            try {
                File::link($target, $link);
            } catch (\Throwable $e) {
                File::copyDirectory($target, $link);
            }
        }

        W3appStorage::ensurePublicLink();
    }

    /**
     * Register the service provider.
     */
    public function register(): void
    {
        $this->app->register(RouteServiceProvider::class);
    }

    /**
     * Register commands in the format of Command::class
     */
    protected function registerCommands(): void
    {
        $this->commands([
            MigrateW3appUploadsCommand::class,
        ]);
    }

    /**
     * Register command Schedules.
     */
    protected function registerCommandSchedules(): void
    {
        // $this->app->booted(function () {
        //     $schedule = $this->app->make(Schedule::class);
        //     $schedule->command('inspire')->hourly();
        // });
    }

    /**
     * Register translations.
     */
    public function registerTranslations(): void
    {
        $langPath = resource_path('lang/modules/'.$this->moduleNameLower);

        if (is_dir($langPath)) {
            $this->loadTranslationsFrom($langPath, $this->moduleNameLower);
            $this->loadJsonTranslationsFrom($langPath);
        } else {
            $this->loadTranslationsFrom(module_path($this->moduleName, 'lang'), $this->moduleNameLower);
            $this->loadJsonTranslationsFrom(module_path($this->moduleName, 'lang'));
        }
    }

    /**
     * Register config.
     */
    protected function registerConfig(): void
    {
        $this->publishes([module_path($this->moduleName, 'config/config.php') => config_path($this->moduleNameLower.'.php')], 'config');
        $this->mergeConfigFrom(module_path($this->moduleName, 'config/config.php'), $this->moduleNameLower);
    }

    /**
     * Register views.
     */
    public function registerViews(): void
    {
        $viewPath = resource_path('views/modules/'.$this->moduleNameLower);
        $sourcePath = module_path($this->moduleName, 'resources/views');

        $this->publishes([$sourcePath => $viewPath], ['views', $this->moduleNameLower.'-module-views']);

        $this->loadViewsFrom(array_merge($this->getPublishableViewPaths(), [$sourcePath]), $this->moduleNameLower);

        $componentNamespace = str_replace('/', '\\', config('modules.namespace').'\\'.$this->moduleName.'\\'.config('modules.paths.generator.component-class.path'));
        Blade::componentNamespace($componentNamespace, $this->moduleNameLower);
    }

    /**
     * Get the services provided by the provider.
     */
    public function provides(): array
    {
        return [];
    }

    private function getPublishableViewPaths(): array
    {
        $paths = [];
        foreach (config('view.paths') as $path) {
            if (is_dir($path.'/modules/'.$this->moduleNameLower)) {
                $paths[] = $path.'/modules/'.$this->moduleNameLower;
            }
        }

        return $paths;
    }

    private function registerAuthorUserIntegration(): void
    {
        User::resolveRelationUsing('w3appAuthor', function (User $user) {
            return $user->hasOne(W3appAuthor::class, 'user_id');
        });

        W3appAuthor::observe(W3appAuthorObserver::class);
        User::observe(UserAuthorAccountObserver::class);

        Event::listen(RouteMatched::class, function (RouteMatched $event) {
            if ($event->route->getName() !== PreventAuthorUserDeletion::USER_DELETE_ROUTE) {
                return;
            }
            PreventAuthorUserDeletion::guard($event->route->parameter('id'));
        });

        $handler = $this->app->make(ExceptionHandler::class);
        if (! method_exists($handler, 'renderable')) {
            return;
        }

        $handler->renderable(function (QueryException $e, $request) {
            $sqlState = $e->errorInfo[0] ?? '';
            $message = $e->getMessage();
            if ($sqlState !== '23000' || ! str_contains($message, 'fk_w3app_authors_user')) {
                return null;
            }

            $text = __('appmanager::appmanager.flash_user_has_author');
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $text,
                ], 422);
            }

            return redirect()->back()->with('error', $text);
        });
    }
}
