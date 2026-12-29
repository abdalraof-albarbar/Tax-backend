<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // the phone of each inspector, so Firebase knows where to send
        Schema::create('device_tokens', function (Blueprint $table) {
            $table->id('device_token_id');
            $table->foreignId('user_id')->index()->constrained()->cascadeOnDelete();
            // logout or a new login deletes the access token, and this row goes with it
            $table->foreignId('personal_access_token_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('token', 1000)->unique(); // the phone's address in Firebase
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_tokens');
    }
};
