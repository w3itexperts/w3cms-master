<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('w3apps', function (Blueprint $table) {
            if (! Schema::hasColumn('w3apps', 'wizard_completed_step')) {
                $table->unsignedTinyInteger('wizard_completed_step')->default(0)->after('status');
            }
        });
    }

    public function down(): void
    {
        Schema::table('w3apps', function (Blueprint $table) {
            if (Schema::hasColumn('w3apps', 'wizard_completed_step')) {
                $table->dropColumn('wizard_completed_step');
            }
        });
    }
};