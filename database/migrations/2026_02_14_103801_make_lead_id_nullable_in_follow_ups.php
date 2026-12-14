<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // First, add the phone column
        Schema::table('follow_ups', function (Blueprint $table) {
            $table->string('phone', 20)->after('user_id')->nullable();
            $table->index('phone');
        });

        // Backfill phone numbers from existing lead relationships
        DB::statement('
            UPDATE follow_ups 
            INNER JOIN leads ON follow_ups.lead_id = leads.id 
            SET follow_ups.phone = leads.phone
        ');

        // Now make lead_id nullable
        Schema::table('follow_ups', function (Blueprint $table) {
            $table->foreignId('lead_id')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Restore lead_id to non-nullable (this will fail if there are null values)
        Schema::table('follow_ups', function (Blueprint $table) {
            $table->foreignId('lead_id')->nullable(false)->change();
        });

        // Remove phone column and index
        Schema::table('follow_ups', function (Blueprint $table) {
            $table->dropIndex(['phone']);
            $table->dropColumn('phone');
        });
    }
};
