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
        Schema::table('call_logs', function (Blueprint $table) {
            $table->string('phone', 20)->after('user_id')->nullable();
            $table->index('phone');
        });

        // Backfill phone numbers from existing lead relationships
        DB::statement('
            UPDATE call_logs 
            INNER JOIN leads ON call_logs.lead_id = leads.id 
            SET call_logs.phone = leads.phone
        ');

        // Now make lead_id nullable
        Schema::table('call_logs', function (Blueprint $table) {
            $table->foreignId('lead_id')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Restore lead_id to non-nullable (this will fail if there are null values)
        Schema::table('call_logs', function (Blueprint $table) {
            $table->foreignId('lead_id')->nullable(false)->change();
        });

        // Remove phone column and index
        Schema::table('call_logs', function (Blueprint $table) {
            $table->dropIndex(['phone']);
            $table->dropColumn('phone');
        });
    }
};
