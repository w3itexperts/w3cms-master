<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('installed_w3apps')) {
            return;
        }

        $duplicates = DB::table('installed_w3apps')
            ->select('w3app_id', 'domain', DB::raw('COUNT(*) as aggregate'))
            ->groupBy('w3app_id', 'domain')
            ->having('aggregate', '>', 1)
            ->get();

        if ($duplicates->isNotEmpty()) {
            throw new \RuntimeException(
                'Cannot add UNIQUE(w3app_id, domain) on installed_w3apps: duplicate rows exist. Resolve them before migrating.'
            );
        }

        DB::statement('ALTER TABLE `installed_w3apps` MODIFY `domain` VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL');

        if (! $this->indexExists('installed_w3apps', 'uq_installed_w3apps_app_domain')) {
            Schema::table('installed_w3apps', function (Blueprint $table) {
                $table->unique(['w3app_id', 'domain'], 'uq_installed_w3apps_app_domain');
            });
        }

        // Drop the old non-unique index only after the unique index can cover the w3app_id FK.
        if ($this->indexExists('installed_w3apps', 'idx_installed_w3apps_app_domain')) {
            Schema::table('installed_w3apps', function (Blueprint $table) {
                $table->dropIndex('idx_installed_w3apps_app_domain');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('installed_w3apps')) {
            return;
        }

        if (! $this->indexExists('installed_w3apps', 'idx_installed_w3apps_app_domain')) {
            Schema::table('installed_w3apps', function (Blueprint $table) {
                $table->index(['w3app_id', 'domain'], 'idx_installed_w3apps_app_domain');
            });
        }

        if ($this->indexExists('installed_w3apps', 'uq_installed_w3apps_app_domain')) {
            Schema::table('installed_w3apps', function (Blueprint $table) {
                $table->dropUnique('uq_installed_w3apps_app_domain');
            });
        }

        DB::statement('ALTER TABLE `installed_w3apps` MODIFY `domain` VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL');
    }

    private function indexExists(string $table, string $index): bool
    {
        $database = Schema::getConnection()->getDatabaseName();

        return DB::table('information_schema.STATISTICS')
            ->where('TABLE_SCHEMA', $database)
            ->where('TABLE_NAME', $table)
            ->where('INDEX_NAME', $index)
            ->exists();
    }
};
