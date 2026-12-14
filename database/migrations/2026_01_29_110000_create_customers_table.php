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
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('lead_id')->unique();
            $table->string('name');
            $table->string('phone');
            $table->string('email')->nullable();

            // Location info
            $table->string('city')->nullable();
            $table->unsignedBigInteger('city_id')->nullable();
            $table->string('state')->nullable();
            $table->unsignedBigInteger('state_id')->nullable();
            $table->string('country')->nullable();

            // Reference to assigned user
            $table->unsignedBigInteger('assigned_to')->nullable();

            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->foreign('lead_id')->references('id')->on('leads')->onDelete('cascade');
            $table->unsignedBigInteger('product_id')->nullable();
            $table->foreign('assigned_to')->references('id')->on('users')->onDelete('set null');

            $table->index('phone');
            $table->index('email');
            $table->index('assigned_to');
            $table->foreign('product_id')->references('id')->on('products')->onDelete('set null');
            $table->index('product_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
