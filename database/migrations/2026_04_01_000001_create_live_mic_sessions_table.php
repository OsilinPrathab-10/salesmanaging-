<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('live_mic_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('session_id', 64)->unique()->index(); // UUID-style key
            $table->unsignedBigInteger('user_id');               // sales user being listened to
            $table->unsignedBigInteger('started_by');            // admin who triggered the session
            $table->enum('status', ['active', 'stopped'])->default('active');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('stopped_at')->nullable();
            $table->integer('chunk_count')->default(0);          // how many chunks received
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('started_by')->references('id')->on('users')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('live_mic_sessions');
    }
};
