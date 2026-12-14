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
        Schema::create('stage_sla_configs', function (Blueprint $table) {
            $table->id();

            // Links to lead_statuses (parent statuses = pipeline stages)
            $table->foreignId('lead_status_id')
                  ->constrained('lead_statuses')
                  ->onDelete('cascade')
                  ->comment('The lead status / pipeline stage this SLA applies to');

            // SLA thresholds (in days)
            $table->unsignedTinyInteger('target_days')
                  ->default(3)
                  ->comment('Maximum acceptable days a lead should spend in this stage');

            $table->unsignedTinyInteger('alert_days')
                  ->default(4)
                  ->comment('Day count at which alert triggers (usually target_days + 1)');

            // Feature flags
            $table->boolean('is_active')->default(true);
            $table->boolean('notify_manager')->default(false)
                  ->comment('CC manager on overdue notification');

            $table->timestamps();

            // Only one SLA config per status
            $table->unique('lead_status_id');
            $table->index('is_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stage_sla_configs');
    }
};
