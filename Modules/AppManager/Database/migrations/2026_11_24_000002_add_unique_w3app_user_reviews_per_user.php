<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('w3app_user_reviews', function (Blueprint $table) {
            $table->unique(['w3app_id', 'user_id'], 'uniq_w3app_user_reviews_app_user');
        });
    }

    public function down(): void
    {
        Schema::table('w3app_user_reviews', function (Blueprint $table) {
            $table->dropUnique('uniq_w3app_user_reviews_app_user');
        });
    }
};