<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Laravel's own table for notifications: one row for each person
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type'); // the notification class
            $table->morphs('notifiable'); // who gets it: notifiable_id is users.id
            $table->text('data'); // JSON, written by toArray() in the class
            $table->timestamp('read_at')->nullable(); // null: not read yet
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
