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
        Schema::create('sla_violations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lead_id')->constrained('leads')->onDelete('cascade');
            $table->foreignId('sla_configuration_id')->nullable()->constrained('sla_configurations')->onDelete('set null');
            
            // Violation details
            $table->enum('violation_type', ['first_contact', 'follow_up', 'escalation'])->comment('Type of SLA violation');
            $table->timestamp('expected_time')->comment('When action was expected');
            $table->timestamp('actual_time')->nullable()->comment('When action actually occurred');
            $table->integer('delay_hours')->default(0)->comment('Hours delayed');
            
            // Assignment tracking
            $table->foreignId('assigned_user_id')->nullable()->constrained('users')->onDelete('set null');
            $table->foreignId('escalated_to_user_id')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('escalated_at')->nullable();
            
            // Resolution
            $table->timestamp('resolved_at')->nullable();
            $table->text('resolution_notes')->nullable();
            $table->enum('status', ['open', 'escalated', 'resolved'])->default('open');
            
            $table->timestamps();
            
            // Indexes
            $table->index('lead_id');
            $table->index('violation_type');
            $table->index('status');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sla_violations');
    }
};
