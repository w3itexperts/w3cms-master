<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('w3app_downloads', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('w3app_id');
            $table->unsignedBigInteger('version_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('domain', 255)->nullable();
            $table->string('technology_platform', 50)->nullable();
            $table->enum('download_type', ['manual', 'api', 'update']);
            $table->dateTime('downloaded_at')->useCurrent();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();

            $table->index(['w3app_id', 'downloaded_at'], 'idx_w3app_downloads_app_date');
            $table->index('version_id', 'idx_w3app_downloads_version');
            $table->index('download_type', 'idx_w3app_downloads_type');

            $table->foreign('w3app_id', 'fk_w3app_downloads_app')
                ->references('id')->on('w3apps')
                ->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreign('version_id', 'fk_w3app_downloads_version')
                ->references('id')->on('w3app_versions')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('w3app_downloads');
    }
};