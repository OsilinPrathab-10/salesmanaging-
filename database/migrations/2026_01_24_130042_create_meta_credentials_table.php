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
        Schema::create('meta_credentials', function (Blueprint $table) {
            $table->id();
            $table->string('name')->comment('Friendly name for this credential set');

            // Meta App Credentials
            $table->string('app_id');
            $table->text('app_secret'); // Encrypted
            $table->text('page_access_token'); // Encrypted
            $table->string('verify_token'); // For webhook verification

            // Page Information
            $table->string('page_id')->unique();
            $table->string('page_name')->nullable();

            // Status
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_verified_at')->nullable();

            $table->timestamps();

            $table->index('page_id');
            $table->index('is_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('meta_credentials');
    }
};
