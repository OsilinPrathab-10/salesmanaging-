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
        // Cleanup: Remove duplicates if they exist (keeping the latest one)
        DB::statement("
            DELETE FROM leads 
            WHERE id NOT IN (
                SELECT id FROM (
                    SELECT MAX(id) as id 
                    FROM leads 
                    GROUP BY phone
                ) as tmp
            )
        ");

        Schema::table('leads', function (Blueprint $table) {
            // First drop existing non-unique index if it exists
            $table->dropIndex(['phone']);
            // Add unique index
            $table->unique('phone');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->dropUnique(['phone']);
            $table->index('phone');
        });
    }
};
