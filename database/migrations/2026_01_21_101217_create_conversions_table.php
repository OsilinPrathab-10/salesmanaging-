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
        Schema::create('conversions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lead_id')->constrained('leads')->cascadeOnDelete();
            $table->foreignId('converted_by')->constrained('users')->cascadeOnDelete();
            
            $table->string('product_name');
            $table->string('product_category')->nullable();
            
            $table->decimal('amount', 10, 2);
            $table->string('currency', 3)->default('INR');
            
            $table->enum('payment_status', ['pending', 'partial', 'completed'])->default('pending');
            $table->string('payment_method')->nullable();
            
            $table->date('conversion_date');
            $table->text('notes')->nullable();
            
            $table->timestamps();
            
            $table->index('lead_id');
            $table->index('converted_by');
            $table->index('conversion_date');
            $table->index('payment_status');
            $table->index(['converted_by', 'conversion_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('conversions');
    }
};
