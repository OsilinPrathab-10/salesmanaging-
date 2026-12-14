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
        Schema::create('revenues', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('lead_id');
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('user_id'); // Salesman who generated this revenue
            $table->decimal('amount', 15, 2)->default(0.00);
            $table->enum('period', ['monthly', 'lifetime'])->default('lifetime');
            $table->integer('month')->nullable(); // Required for monthly
            $table->integer('year')->nullable();  // Required for monthly
            $table->timestamps();

            $table->foreign('lead_id')->references('id')->on('leads')->onDelete('cascade');
            $table->foreign('product_id')->references('id')->on('products')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');

            // Unique constraint to prevent duplicate entries
            // For monthly: one entry per lead, product, month, year
            // For lifetime: one entry per lead, product (month/year will be null)
            $table->unique(['lead_id', 'product_id', 'month', 'year'], 'unique_revenue_entry');

            $table->index(['lead_id', 'product_id']);
            $table->index('user_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('revenues');
    }
};
