<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('w3app_user_reviews', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('w3app_id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedTinyInteger('rating');
            $table->string('title', 191)->nullable();
            $table->text('review')->nullable();
            $table->unsignedTinyInteger('status')->default(1);
            $table->boolean('is_verified_purchase')->default(false);
            $table->unsignedInteger('helpful_count')->default(0);
            $table->timestamps();

            $table->index(['w3app_id', 'status'], 'idx_w3app_user_reviews_app_status');
            $table->index('user_id', 'idx_w3app_user_reviews_user');

            $table->foreign('w3app_id', 'fk_w3app_user_reviews_app')
                ->references('id')->on('w3apps')
                ->cascadeOnUpdate()->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('w3app_user_reviews');
    }
};