<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The questions of one visit, with the inspector's answers.
        // The question is copied here, so changing the template later does not change old visits
        Schema::create('visit_questions', function (Blueprint $table) {
            $table->id('visit_question_id');
            $table->foreignId('visit_id')->constrained('visits', 'visit_id');
            // null: the supervisor wrote this question for this visit only
            $table->foreignId('question_id')->nullable()->index()->constrained('questions', 'question_id');

            // copied from the template
            $table->text('text');
            $table->rawColumn('type', 'question_type');
            $table->jsonb('options')->nullable();
            $table->boolean('is_required')->default(false);
            $table->unsignedInteger('position');

            // null until the inspector answers
            $table->text('answer')->nullable();
            $table->timestamp('answered_at')->nullable();
            $table->timestamps();

            // the same template question is not copied twice to one visit
            $table->unique(['visit_id', 'question_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visit_questions');
    }
};
