<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('w3app_category_map', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('w3app_id');
            $table->unsignedBigInteger('category_id');
            $table->boolean('is_primary')->default(false);
            $table->integer('sort_order')->default(0);
            $table->timestamp('created_at')->nullable()->useCurrent();

            $table->unique(['w3app_id', 'category_id'], 'uq_w3app_category_map_pair');
            $table->index(['category_id', 'sort_order'], 'idx_w3app_category_map_category_order');
            $table->index(['w3app_id', 'is_primary'], 'idx_w3app_category_map_primary');

            $table->foreign('w3app_id', 'fk_w3app_category_map_app')
                ->references('id')->on('w3apps')
                ->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreign('category_id', 'fk_w3app_category_map_category')
                ->references('id')->on('w3app_categories')
                ->cascadeOnUpdate()->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('w3app_category_map');
    }
};