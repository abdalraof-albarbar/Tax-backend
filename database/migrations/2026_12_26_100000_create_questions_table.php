<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // migrate:fresh drops tables but not types.
        DB::statement('DROP TYPE IF EXISTS question_type');
        DB::statement("CREATE TYPE question_type AS ENUM ('yes_no', 'text', 'number', 'choice')");

        // The template: the questions of each activity type, written by the admin
        Schema::create('questions', function (Blueprint $table) {
            $table->id('question_id');
            $table->foreignId('activity_type_id')->index()->constrained('activity_types', 'activity_type_id');
            $table->text('text');
            $table->rawColumn('type', 'question_type');
            $table->jsonb('options')->nullable(); // only for a "choice" question
            $table->boolean('is_required')->default(false);
            $table->unsignedInteger('position'); // the order on the screen
            $table->boolean('is_active')->default(true); // a question is stopped, not deleted
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('questions');
        DB::statement('DROP TYPE IF EXISTS question_type');
    }
};
