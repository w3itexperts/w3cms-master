<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('w3app_submission_reviews', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('w3app_id');
            $table->unsignedBigInteger('version_id')->nullable();
            $table->unsignedBigInteger('reviewer_id')->nullable();
            $table->unsignedTinyInteger('review_status')->default(1);
            $table->unsignedTinyInteger('review_type')->default(1);
            $table->longText('review_notes')->nullable();
            $table->dateTime('reviewed_at')->nullable();
            $table->timestamps();

            $table->index('w3app_id', 'idx_w3app_submission_reviews_app');
            $table->index('version_id', 'idx_w3app_submission_reviews_version');
            $table->index('review_status', 'idx_w3app_submission_reviews_status');
            $table->index('reviewer_id', 'idx_w3app_submission_reviews_reviewer');

            $table->foreign('w3app_id', 'fk_w3app_submission_reviews_app')
                ->references('id')->on('w3apps')
                ->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreign('version_id', 'fk_w3app_submission_reviews_version')
                ->references('id')->on('w3app_versions')
                ->cascadeOnUpdate()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('w3app_submission_reviews');
    }
};