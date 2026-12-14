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
        Schema::table('campaigns', function (Blueprint $table) {
            // 1. Drop existing index that uses campaign_id
            $table->dropIndex(['platform', 'campaign_id']);
            
            // 2. Change column type to TEXT for JSON support
            $table->text('campaign_id')->nullable()->change();
            
            // 3. Optional: Add a refined index if needed (cannot be full TEXT)
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('campaigns', function (Blueprint $table) {
            $table->string('campaign_id', 255)->nullable()->change();
            $table->index(['platform', 'campaign_id']);
        });
    }
};
