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
        Schema::create('app_settings', function (Blueprint $table) {
            $table->id();
            
            // Branding
            $table->string('app_name')->default('Lead Management');
            $table->string('logo_path')->nullable();
            $table->string('icon_path')->nullable();
            $table->string('facebook_icon_path')->nullable();
            $table->string('google_icon_path')->nullable();
            $table->string('instagram_icon_path')->nullable();
            $table->string('website_icon_path')->nullable();
            $table->string('referral_icon_path')->nullable();
            $table->string('other_icon_path')->nullable();
            $table->string('splash_screen_path')->nullable();
            
            // Primary Colors
            $table->string('primary_color')->default('#3498db');
            $table->string('secondary_color')->default('#2ecc71');
            $table->string('accent_color')->default('#e74c3c');
            
            // Background Colors
            $table->string('background_color')->default('#ffffff');
            $table->string('surface_color')->default('#f8f9fa');
            
            // Text Colors
            $table->string('text_primary_color')->default('#212529');
            $table->string('text_secondary_color')->default('#6c757d');
            
            // Status Colors
            $table->string('success_color')->default('#28a745');
            $table->string('warning_color')->default('#ffc107');
            $table->string('error_color')->default('#dc3545');
            $table->string('info_color')->default('#17a2b8');
            
            // Additional Settings
            $table->string('font_family')->default('Roboto');
            $table->boolean('dark_mode_enabled')->default(false);
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('app_settings');
    }
};
