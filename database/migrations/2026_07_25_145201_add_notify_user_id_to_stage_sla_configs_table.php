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
        Schema::table('stage_sla_configs', function (Blueprint $table) {
            $table->foreignId('notify_user_id')
                  ->nullable()
                  ->after('notify_manager')
                  ->constrained('users')
                  ->nullOnDelete()
                  ->comment('Specific user to notify (excluding Sales Executive)');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('stage_sla_configs', function (Blueprint $table) {
            $table->dropForeign(['notify_user_id']);
            $table->dropColumn('notify_user_id');
        });
    }
};
