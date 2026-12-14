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
        Schema::create('call_durations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lead_id')->nullable()->constrained('leads')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->string('phone');
            $table->string('call_type')->nullable();
            $table->integer('duration')->default(0)->comment('Duration in seconds');
            $table->string('status')->nullable();
            $table->timestamp('called_at')->nullable();
            $table->timestamp('called_end')->nullable();
            $table->boolean('is_pushed')->default(false);
            $table->integer('push_attempts')->default(0);
            $table->text('failure_reason')->nullable();
            $table->timestamps();

            // Indexes and Unique Constraints
            $table->index('phone');
            $table->index('called_at');
            $table->index('is_pushed');
            // Prevent duplicates: same user, same phone, same time
            $table->unique(['user_id', 'phone', 'called_at'], 'user_phone_called_at_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('call_durations');
    }
};
