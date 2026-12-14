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
        Schema::table('lead_statuses', function (Blueprint $table) {
            $table->unsignedInteger('min_outgoing_calls')
                ->default(0)
                ->after('is_active')
                ->comment('Minimum outgoing calls required to set this status on a lead. 0 = no restriction.');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lead_statuses', function (Blueprint $table) {
            $table->dropColumn('min_outgoing_calls');
        });
    }
};
