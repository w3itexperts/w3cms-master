<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('w3apps', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->unsignedBigInteger('author_id')->nullable();
            $table->string('code', 100)->unique('uq_w3apps_code');
            $table->string('title', 191);
            $table->string('slug', 191)->unique('uq_w3apps_slug');
            $table->longText('description')->nullable();
            $table->longText('excerpt')->nullable();
            $table->enum('type', ['A', 'T', 'M', 'S']);
            $table->string('icon', 2048)->nullable();
            $table->string('preview_image', 2048)->nullable();
            $table->text('keywords')->nullable();
            $table->text('feature_tags')->nullable();
            $table->enum('technology_platform', ['L', 'PD', 'C', 'Ck'])->nullable()->default('L');
            $table->string('demo_link', 2048)->nullable();
            $table->string('documentation_link', 2048)->nullable();
            $table->boolean('is_core')->default(false);
            $table->boolean('is_featured')->default(false);
            $table->date('launching_date')->nullable();
            $table->enum('status', ['P', 'D', 'TM', 'L'])->default('P');
            $table->timestamps();

            $table->index('parent_id', 'idx_w3apps_parent');
            $table->index('author_id', 'idx_w3apps_author');
            $table->index(['type', 'status'], 'idx_w3apps_type_status');
            $table->index('is_featured', 'idx_w3apps_featured');

            $table->foreign('parent_id', 'fk_w3apps_parent')
                ->references('id')->on('w3apps')
                ->cascadeOnUpdate()->nullOnDelete();
            $table->foreign('author_id', 'fk_w3apps_author')
                ->references('id')->on('w3app_authors')
                ->cascadeOnUpdate()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('w3apps');
    }
};