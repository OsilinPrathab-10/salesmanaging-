<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('whatsapp_automations', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // e.g., "Welcome Message", "Follow-up Reminder"
            $table->string('trigger_event'); // e.g., "lead_created", "follow_up_due", "status_changed"
            $table->string('template_name'); // Gallabox template name
            $table->json('conditions')->nullable(); // Additional conditions (e.g., {"status": "new"})
            $table->boolean('is_active')->default(true);
            $table->integer('delay_minutes')->default(0); // Delay before sending (0 = immediate)
            $table->text('description')->nullable(); // Human-readable description
            $table->timestamps();

            // Indexes
            $table->index('trigger_event');
            $table->index('is_active');
            $table->index(['trigger_event', 'is_active']);
        });

        // Insert default automation rules
        DB::table('whatsapp_automations')->insert([
            [
                'name' => 'Lead Assignment Notification',
                'trigger_event' => 'lead_assigned',
                'template_name' => 'lead_new_assigned_with_contact_1',
                'conditions' => null,
                'is_active' => true,
                'delay_minutes' => 0,
                'description' => 'Sends WhatsApp notification to lead when assigned to a sales user',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Welcome Message',
                'trigger_event' => 'lead_created',
                'template_name' => 'welcome_message_lead',
                'conditions' => json_encode(['source_platform' => ['whatsapp', 'website']]),
                'is_active' => false, // Disabled by default
                'delay_minutes' => 5,
                'description' => 'Sends welcome message to new leads from WhatsApp or Website',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Follow-up Reminder',
                'trigger_event' => 'follow_up_due',
                'template_name' => 'lead_followup_notification',
                'conditions' => null,
                'is_active' => false, // Disabled by default
                'delay_minutes' => -30, // 30 minutes before due time
                'description' => 'Reminds lead about upcoming follow-up 30 minutes before scheduled time',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Status Change Notification',
                'trigger_event' => 'status_changed',
                'template_name' => 'lead_interested_update',
                'conditions' => json_encode(['new_status' => ['Qualified', 'Interested']]),
                'is_active' => false, // Disabled by default
                'delay_minutes' => 0,
                'description' => 'Notifies lead when their status changes to Qualified or Interested',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Missed Follow-up Alert',
                'trigger_event' => 'follow_up_missed',
                'template_name' => 'new_lead_alert',
                'conditions' => null,
                'is_active' => false, // Disabled by default
                'delay_minutes' => 60, // 1 hour after missed
                'description' => 'Sends alert to lead when a follow-up was missed',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Conversion Congratulations',
                'trigger_event' => 'lead_converted',
                'template_name' => 'kyc_verified',
                'conditions' => null,
                'is_active' => false, // Disabled by default
                'delay_minutes' => 0,
                'description' => 'Congratulates lead on successful conversion',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('whatsapp_automations');
    }
};
