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
            // Check if columns don't exist before adding them
            if (!Schema::hasColumn('leads', 'city_id')) {
                $table->unsignedBigInteger('city_id')->nullable()->after('city');
                $table->index('city_id', 'leads_city_id_index');
            }

            if (!Schema::hasColumn('leads', 'state_id')) {
                $table->unsignedBigInteger('state_id')->nullable()->after('state');
                $table->index('state_id', 'leads_state_id_index');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            if (Schema::hasColumn('leads', 'city_id')) {
                $table->dropIndex('leads_city_id_index');
                $table->dropColumn('city_id');
            }

            if (Schema::hasColumn('leads', 'state_id')) {
                $table->dropIndex('leads_state_id_index');
                $table->dropColumn('state_id');
            }
        });
    }
};
