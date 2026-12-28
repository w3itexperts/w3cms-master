<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('w3apps')) {
            Schema::table('w3apps', function (Blueprint $table) {
                if (Schema::hasColumn('w3apps', 'parent_w3app_id') && ! Schema::hasColumn('w3apps', 'parent_id')) {
                    $table->renameColumn('parent_w3app_id', 'parent_id');
                }
                if (! Schema::hasColumn('w3apps', 'excerpt')) {
                    $table->longText('excerpt')->nullable()->after('description');
                }
            });
        }

        if (Schema::hasTable('w3app_authors') && ! Schema::hasColumn('w3app_authors', 'user_id')) {
            Schema::table('w3app_authors', function (Blueprint $table) {
                $table->unsignedBigInteger('user_id')->nullable()->after('id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('w3app_authors') && Schema::hasColumn('w3app_authors', 'user_id')) {
            Schema::table('w3app_authors', function (Blueprint $table) {
                $table->dropColumn('user_id');
            });
        }

        if (Schema::hasTable('w3apps')) {
            Schema::table('w3apps', function (Blueprint $table) {
                if (Schema::hasColumn('w3apps', 'excerpt')) {
                    $table->dropColumn('excerpt');
                }
                if (Schema::hasColumn('w3apps', 'parent_id') && ! Schema::hasColumn('w3apps', 'parent_w3app_id')) {
                    $table->renameColumn('parent_id', 'parent_w3app_id');
                }
            });
        }
    }
};