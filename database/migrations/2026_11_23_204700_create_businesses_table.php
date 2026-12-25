<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('businesses', function (Blueprint $table) {
            $table->string('tax_number')->primary();
            $table->string('name');
            $table->string('activity_type');
            $table->boolean('is_active')->default(true);
            // the inspector must be within 50 meters of this point to start a visit
            $table->geography('location', subtype: 'point', srid: 4326);
            $table->foreignId('region_id')->constrained('regions', 'region_id');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('businesses');
    }
};
