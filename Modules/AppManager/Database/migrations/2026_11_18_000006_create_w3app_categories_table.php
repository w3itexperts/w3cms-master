<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('w3app_categories', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->string('code', 100)->unique('uq_w3app_categories_code');
            $table->string('title', 191);
            $table->string('slug', 191)->unique('uq_w3app_categories_slug');
            $table->enum('category_scope', ['ALL', 'A', 'T', 'M', 'S'])->default('ALL');
            $table->text('description')->nullable();
            $table->string('icon', 2048)->nullable();
            $table->integer('sort_order')->default(0);
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamps();

            $table->index('parent_id', 'idx_w3app_categories_parent');
            $table->index(['status', 'sort_order'], 'idx_w3app_categories_status_order');

            $table->foreign('parent_id', 'fk_w3app_categories_parent')
                ->references('id')->on('w3app_categories')
                ->cascadeOnUpdate()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('w3app_categories');
    }
};