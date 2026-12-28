<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('w3app_dependencies', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('w3app_id');
            $table->unsignedBigInteger('dependency_w3app_id');
            $table->enum('dependency_type', ['R', 'O', 'C']);
            $table->string('minimum_version', 50)->nullable();
            $table->string('maximum_version', 50)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(
                ['w3app_id', 'dependency_w3app_id', 'dependency_type'],
                'uq_w3app_dependency_pair_type'
            );
            $table->index('dependency_w3app_id', 'idx_w3app_dependencies_target');

            $table->foreign('w3app_id', 'fk_w3app_dependencies_app')
                ->references('id')->on('w3apps')
                ->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreign('dependency_w3app_id', 'fk_w3app_dependencies_target')
                ->references('id')->on('w3apps')
                ->cascadeOnUpdate()->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('w3app_dependencies');
    }
};