<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('w3app_versions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('w3app_id');
            $table->string('version', 50);
            $table->enum('release_type', ['major', 'minor', 'patch']);
            $table->enum('development_status', ['P', 'D', 'TM', 'L']);
            $table->unsignedTinyInteger('release_status')->default(1);
            $table->string('minimum_w3cms_version', 50)->nullable();
            $table->string('minimum_php_version', 50)->nullable();
            $table->longText('release_notes')->nullable();
            $table->string('package_file', 2048)->nullable();
            $table->unsignedBigInteger('package_size')->nullable();
            $table->string('checksum', 255)->nullable();
            $table->dateTime('released_at')->nullable();
            $table->timestamps();

            $table->unique(['w3app_id', 'version'], 'uq_w3app_versions_app_version');
            $table->index('release_status', 'idx_w3app_versions_release_status');
            $table->index('development_status', 'idx_w3app_versions_development_status');

            $table->foreign('w3app_id', 'fk_w3app_versions_app')
                ->references('id')->on('w3apps')
                ->cascadeOnUpdate()->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('w3app_versions');
    }
};