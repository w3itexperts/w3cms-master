<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('installed_w3apps', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('w3app_id');
            $table->unsignedBigInteger('w3app_version_id')->nullable();
            $table->string('domain', 255)->charset('utf8mb4')->collation('utf8mb4_bin');
            $table->string('status', 30);
            $table->dateTime('installed_at')->nullable();
            $table->dateTime('enabled_at')->nullable();
            $table->dateTime('disabled_at')->nullable();
            $table->dateTime('uninstalled_at')->nullable();
            $table->dateTime('last_checked_at')->nullable();
            $table->timestamps();

            $table->unique(['w3app_id', 'domain'], 'uq_installed_w3apps_app_domain');
            $table->index('w3app_version_id', 'idx_installed_w3apps_version');
            $table->index('status', 'idx_installed_w3apps_status');

            $table->foreign('w3app_id', 'fk_installed_w3apps_app')
                ->references('id')->on('w3apps')
                ->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreign('w3app_version_id', 'fk_installed_w3apps_version')
                ->references('id')->on('w3app_versions')
                ->cascadeOnUpdate()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('installed_w3apps');
    }
};