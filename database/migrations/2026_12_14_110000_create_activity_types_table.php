<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_types', function (Blueprint $table) {
            $table->id('activity_type_id');
            $table->string('name')->unique();
            $table->timestamps();
        });

        // The two activity types that exist today (more can be added through the API)
        $now = now();
        DB::table('activity_types')->insert([
            ['name' => 'نشاط شركة', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'نشاط تجاري', 'created_at' => $now, 'updated_at' => $now],
        ]);
        $commercialId = DB::table('activity_types')->where('name', 'نشاط تجاري')->value('activity_type_id');

        Schema::table('businesses', function (Blueprint $table) {
            $table->foreignId('activity_type_id')->nullable()->constrained('activity_types', 'activity_type_id');
        });

        // Existing businesses are demo data: all of them become "نشاط تجاري"
        DB::table('businesses')->update(['activity_type_id' => $commercialId]);

        Schema::table('businesses', function (Blueprint $table) {
            $table->unsignedBigInteger('activity_type_id')->nullable(false)->change();
            $table->dropColumn('activity_type');
        });
    }

    public function down(): void
    {
        Schema::table('businesses', function (Blueprint $table) {
            $table->string('activity_type')->nullable();
        });

        DB::statement('update businesses set activity_type = (select name from activity_types where activity_types.activity_type_id = businesses.activity_type_id)');

        Schema::table('businesses', function (Blueprint $table) {
            $table->string('activity_type')->nullable(false)->change();
            $table->dropConstrainedForeignId('activity_type_id');
        });

        Schema::dropIfExists('activity_types');
    }
};
