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
        Schema::create('sales_targets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->nullable()->constrained('sales_teams')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->enum('target_type', ['team', 'individual']);
            $table->enum('period_type', ['monthly', 'quarterly', 'yearly']);
            $table->date('start_date');
            $table->date('end_date');
            
            // Target metrics
            $table->integer('target_leads')->default(0);
            $table->integer('target_conversions')->default(0);
            $table->decimal('target_revenue', 15, 2)->default(0);
            
            // Achievement tracking
            $table->integer('achieved_leads')->default(0);
            $table->integer('achieved_conversions')->default(0);
            $table->decimal('achieved_revenue', 15, 2)->default(0);
            
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            
            $table->index('team_id');
            $table->index('user_id');
            $table->index(['start_date', 'end_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sales_targets');
    }
};
