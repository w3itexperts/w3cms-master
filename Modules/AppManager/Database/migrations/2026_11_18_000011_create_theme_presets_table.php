<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('theme_presets', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('w3app_id');
            $table->string('title', 191);
            $table->string('preview_image', 2048)->nullable();
            $table->string('demo_link', 2048)->nullable();
            $table->longText('preset_data_xml')->nullable();
            $table->integer('sort_order')->default(0);
            $table->string('status', 20)->default('active');
            $table->timestamps();

            $table->index(['w3app_id', 'sort_order'], 'idx_theme_presets_app_order');
            $table->index('status', 'idx_theme_presets_status');

            $table->foreign('w3app_id', 'fk_theme_presets_app')
                ->references('id')->on('w3apps')
                ->cascadeOnUpdate()->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('theme_presets');
    }
};