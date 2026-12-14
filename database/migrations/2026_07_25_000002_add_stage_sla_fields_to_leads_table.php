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
        Schema::table('leads', function (Blueprint $table) {
            // Timestamp when lead entered its current stage/status (auto-set on status change)
            $table->timestamp('stage_entry_date')
                  ->nullable()
                  ->after('status_updated_at')
                  ->comment('Auto-set when lead_status_id changes — used for per-stage SLA tracking');

            // Computed overdue flag set by daily scheduled job
            $table->boolean('stage_overdue')
                  ->default(false)
                  ->after('stage_entry_date')
                  ->comment('True when days in current stage exceeds stage_sla_configs.alert_days');

            // Count of total stage/status changes since lead creation
            $table->unsignedInteger('stage_change_count')
                  ->default(0)
                  ->after('stage_overdue')
                  ->comment('Increments on each lead_status_id change. 0 = never touched.');

            // Indexes for daily job performance
            $table->index('stage_overdue');
            $table->index('stage_entry_date');
            $table->index('stage_change_count');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->dropIndex(['stage_overdue']);
            $table->dropIndex(['stage_entry_date']);
            $table->dropIndex(['stage_change_count']);
            $table->dropColumn(['stage_entry_date', 'stage_overdue', 'stage_change_count']);
        });
    }
};
