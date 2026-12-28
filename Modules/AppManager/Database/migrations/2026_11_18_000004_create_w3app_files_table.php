<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('w3app_files', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('w3app_id');
            $table->unsignedBigInteger('w3app_version_id')->nullable();
            $table->string('title', 191);
            $table->text('detail')->nullable();
            $table->string('file', 2048);
            $table->unsignedBigInteger('size')->nullable();
            $table->string('type', 50)->comment('File purpose: screenshot, documentation, video, archive, other');
            $table->timestamps();

            $table->index('w3app_id', 'idx_w3app_files_app');
            $table->index('w3app_version_id', 'idx_w3app_files_version');
            $table->index('type', 'idx_w3app_files_type');

            $table->foreign('w3app_id', 'fk_w3app_files_app')
                ->references('id')->on('w3apps')
                ->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreign('w3app_version_id', 'fk_w3app_files_version')
                ->references('id')->on('w3app_versions')
                ->cascadeOnUpdate()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('w3app_files');
    }
};