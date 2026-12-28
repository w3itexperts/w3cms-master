<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('w3app_authors', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('name', 191);
            $table->string('email', 191)->unique('uq_w3app_authors_email');
            $table->string('website', 2048)->nullable();
            $table->string('company', 191)->nullable();
            $table->string('avatar', 2048)->nullable();
            $table->text('bio')->nullable();
            $table->enum('author_type', ['individual', 'company', 'w3cms']);
            $table->enum('verification_status', ['pending', 'verified', 'rejected'])->default('pending');
            $table->string('status', 30)->default('active');
            $table->timestamps();

            $table->index('status', 'idx_w3app_authors_status');
            $table->index('verification_status', 'idx_w3app_authors_verification');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('w3app_authors');
    }
};