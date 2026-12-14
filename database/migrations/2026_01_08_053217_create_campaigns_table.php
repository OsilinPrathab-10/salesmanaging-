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
        Schema::create('campaigns', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('campaign_id')->nullable()->comment('External platform campaign ID');

            // Platform type
            $table->enum('platform', ['facebook', 'instagram', 'google', 'whatsapp', 'manual'])->default('manual');

            // Meta (Facebook/Instagram) specific fields
            $table->string('facebook_page_id')->nullable()->comment('Meta Page ID');
            $table->string('facebook_form_id')->nullable()->comment('Meta Lead Form ID');

            $table->enum('status', ['active', 'paused', 'completed'])->default('active');

            $table->decimal('budget', 10, 2)->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();

            $table->integer('total_leads')->default(0);
            $table->integer('total_conversions')->default(0);

            $table->timestamps();

            $table->index('platform');
            $table->index('status');
            $table->index(['platform', 'campaign_id']);
            $table->index('facebook_form_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('campaigns');
    }
};
