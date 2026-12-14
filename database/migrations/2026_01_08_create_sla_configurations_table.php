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
        Schema::create('sla_configurations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->nullable()->constrained('campaigns')->nullOnDelete();
            
            // SLA timings in hours
            $table->integer('first_contact_hours')->default(2)->comment('Hours to make first contact');
            $table->integer('follow_up_hours')->default(24)->comment('Hours between follow-ups');
            $table->integer('max_follow_ups')->default(5)->comment('Maximum follow-up attempts');
            
            // Escalation settings
            $table->boolean('escalation_enabled')->default(true);
            $table->integer('escalation_after_hours')->default(48)->comment('Escalate if no contact after X hours');
            $table->foreignId('escalate_to_user_id')->nullable()->constrained('users')->nullOnDelete();
            
            // Notifications
            $table->boolean('notify_manager')->default(true);
            $table->boolean('notify_admin')->default(false);
            
            $table->timestamps();
            
            $table->index('campaign_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sla_configurations');
    }
};
