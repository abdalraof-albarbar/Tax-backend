<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Fails with a clear database error if two regions already share a name
    // (fix the duplicates by hand first, nothing is merged or deleted here).
    public function up(): void
    {
        Schema::table('regions', function (Blueprint $table) {
            $table->unique('name');
        });
    }

    public function down(): void
    {
        Schema::table('regions', function (Blueprint $table) {
            $table->dropUnique(['name']);
        });
    }
};
