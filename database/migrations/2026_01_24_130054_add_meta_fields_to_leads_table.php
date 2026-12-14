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
        Schema::table('leads', function (Blueprint $table) {
            // Meta Lead Ads specific field
            $table->string('facebook_leadgen_id')->nullable()->unique()->after('email')
                ->comment('Unique leadgen ID from Meta for deduplication');

            // Campaign association via foreign key
            $table->foreignId('campaign_id')->nullable()->after('campaign_name')
                ->constrained('campaigns')->nullOnDelete();

            $table->index('facebook_leadgen_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->dropForeign(['campaign_id']);
            $table->dropColumn(['facebook_leadgen_id', 'campaign_id']);
        });
    }
};
