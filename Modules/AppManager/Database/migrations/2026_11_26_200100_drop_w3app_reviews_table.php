<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('w3app_reviews');
    }

    public function down(): void
    {
        // Obsolete leftover table. Do not recreate.
    }
};
