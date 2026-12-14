<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tasks', function (Blueprint $table) {
            $table->id('task_id');
            $table->string('title');
            $table->text('description')->nullable();
            $table->foreignId('activity_type_id')->constrained('activity_types', 'activity_type_id');
            $table->timestamps();

            $table->index('activity_type_id');
        });

        // many-to-many: a visit has many tasks, a task appears in many visits
        Schema::create('visit_task', function (Blueprint $table) {
            $table->foreignId('visit_id')->constrained('visits', 'visit_id')->cascadeOnDelete();
            $table->foreignId('task_id')->constrained('tasks', 'task_id');
            $table->boolean('is_done')->default(false);
            $table->timestamp('done_at')->nullable();

            $table->primary(['visit_id', 'task_id']);
            $table->index('task_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visit_task');
        Schema::dropIfExists('tasks');
    }
};
