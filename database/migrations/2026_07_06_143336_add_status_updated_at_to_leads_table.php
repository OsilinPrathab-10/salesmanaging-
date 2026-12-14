<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->timestamp('status_updated_at')->nullable()->after('lead_status_id')
                  ->comment('Timestamp when lead_status_id was last changed');
        });

        // Back-fill with updated_at as the best available approximation for existing rows
        DB::statement('UPDATE leads SET status_updated_at = updated_at WHERE status_updated_at IS NULL');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->dropColumn('status_updated_at');
        });
    }
};
