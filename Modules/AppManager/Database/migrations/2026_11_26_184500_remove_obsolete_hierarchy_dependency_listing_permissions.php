<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Remove Spatie and temp permissions created for the deleted
     * Hierarchy Explorer and Dependency Audit listing pages.
     */
    public function up(): void
    {
        $controllerClasses = [
            'Modules\\AppManager\\App\\Http\\Controllers\\Admin\\HierarchyController',
            'Modules\\AppManager\\App\\Http\\Controllers\\Admin\\DependenciesController',
        ];

        $this->removeSpatiePermissions($controllerClasses);
        $this->removeTempPermissions($controllerClasses);
        $this->forgetPermissionCache();
    }

    public function down(): void
    {
        // Obsolete listing permissions are not restored.
    }

    /**
     * @param  list<string>  $controllerClasses
     */
    protected function removeSpatiePermissions(array $controllerClasses): void
    {
        if (! Schema::hasTable('permissions')) {
            return;
        }

        $permissionIds = DB::table('permissions')
            ->where(function ($query) use ($controllerClasses) {
                $query->where('name', 'like', 'AppManager > %HierarchyController%')
                    ->orWhere('name', 'like', 'AppManager > %DependenciesController%')
                    ->orWhere('action', 'like', 'AppManager/%HierarchyController@%')
                    ->orWhere('action', 'like', 'AppManager/%DependenciesController@%');

                foreach ($controllerClasses as $class) {
                    $query->orWhere('action', 'like', '%'.$class.'@%');
                }
            })
            ->pluck('id')
            ->all();

        if ($permissionIds === []) {
            return;
        }

        if (Schema::hasTable('role_has_permissions')) {
            DB::table('role_has_permissions')->whereIn('permission_id', $permissionIds)->delete();
        }

        if (Schema::hasTable('model_has_permissions')) {
            DB::table('model_has_permissions')->whereIn('permission_id', $permissionIds)->delete();
        }

        DB::table('permissions')->whereIn('id', $permissionIds)->delete();
    }

    /**
     * @param  list<string>  $controllerClasses
     */
    protected function removeTempPermissions(array $controllerClasses): void
    {
        if (! Schema::hasTable('temp_permissions')) {
            return;
        }

        $controllerIds = DB::table('temp_permissions')
            ->where('type', 'Controller')
            ->where(function ($query) use ($controllerClasses) {
                $query->whereIn('name', $controllerClasses);
                foreach ($controllerClasses as $class) {
                    $query->orWhere('path', 'like', $class.'%');
                }
            })
            ->pluck('id')
            ->all();

        if ($controllerIds === []) {
            return;
        }

        DB::table('temp_permissions')
            ->where('type', 'Action')
            ->whereIn('parent_id', $controllerIds)
            ->delete();

        DB::table('temp_permissions')
            ->whereIn('id', $controllerIds)
            ->delete();
    }

    protected function forgetPermissionCache(): void
    {
        try {
            app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
        } catch (\Throwable $e) {
            // Cache flush is best-effort; the rows are already removed.
        }
    }
};
