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
        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->string('full_name');
            $table->string('phone', 20);
            $table->string('email')->nullable();

            // Source information
            $table->enum('source_platform', [
                'facebook',
                'instagram',
                'google',
                'whatsapp',
                'landing_page',
                'manual'
            ]);
            $table->string('campaign_name')->nullable();
            $table->string('ad_name')->nullable();
            $table->string('utm_source')->nullable();
            $table->string('utm_campaign')->nullable();
            $table->string('utm_medium')->nullable();
            $table->string('utm_term')->nullable();
            $table->string('utm_content')->nullable();

            // Lead management
            $table->foreignId('lead_status_id')->default(1)->constrained('lead_statuses');
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('priority', ['low', 'medium', 'high'])->default('medium');

            // Location information
            $table->string('location')->nullable();
            $table->string('city')->nullable();
            $table->string('state')->nullable();
            $table->string('country')->nullable();
            $table->string('language')->nullable();

            // Additional information
            $table->string('interested_product')->nullable();
            $table->text('notes')->nullable();
            $table->string('device_type')->nullable();
            $table->string('ip_address', 45)->nullable();

            // Block fields
            $table->boolean('is_blocked')->default(false);
            $table->timestamp('blocked_at')->nullable();
            $table->foreignId('blocked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('block_reason')->nullable();

            // Report fields
            $table->boolean('is_reported')->default(false);
            $table->timestamp('reported_at')->nullable();
            $table->foreignId('reported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('report_reason')->nullable();

            $table->timestamps();

            // Indexes for performance
            $table->index('source_platform');
            $table->index('lead_status_id');
            $table->index('assigned_to');
            $table->index('phone');
            $table->index('email');
            $table->index('created_at');
            $table->index('is_blocked');
            $table->index('is_reported');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('leads');
    }
};
