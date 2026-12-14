<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('scheduled_alarms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('follow_up_id')->constrained('follow_ups')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();

            $table->timestamp('alarm_time'); // When the alarm should trigger
            $table->timestamp('early_alarm_time')->nullable(); // 10-minute early warning

            $table->timestamp('fcm_sent_at')->nullable(); // When FCM was sent
            $table->string('fcm_message_id')->nullable(); // FCM message tracking ID
            $table->enum('delivery_status', ['pending', 'sent', 'delivered', 'failed'])->default('pending');
            $table->enum('alarm_type', ['main', 'early', 'snooze'])->default('main');
            $table->integer('snooze_count')->default(0);

            $table->text('error_message')->nullable(); // Store error if FCM fails
            $table->timestamps();

            $table->index('follow_up_id');
            $table->index('user_id');
            $table->index('alarm_time');
            $table->index('delivery_status');
            $table->index(['user_id', 'delivery_status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('scheduled_alarms');
    }
};
