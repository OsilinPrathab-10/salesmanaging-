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
        Schema::create('call_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lead_id')->constrained('leads')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();

            $table->enum('call_type', ['incoming', 'outgoing']);
            $table->integer('duration')->default(0)->comment('Duration in seconds');
            $table->enum('status', ['answered', 'failed', 'missed']);

            $table->text('notes')->nullable();
            $table->string('recording_url')->nullable();

            $table->timestamp('called_at');
            $table->timestamp('called_end')->nullable();
            $table->timestamps();

            $table->index('lead_id');
            $table->index('user_id');
            $table->index('called_at');
            $table->index(['user_id', 'called_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('call_logs');
    }
};
