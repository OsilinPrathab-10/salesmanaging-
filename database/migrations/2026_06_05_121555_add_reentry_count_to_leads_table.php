<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->unsignedInteger('reentry_count')
                  ->default(0)
                  ->after('reassigned_at')
                  ->comment('Number of times this lead has re-entered the CRM (duplicate phone/email re-submitted)');
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->dropColumn('reentry_count');
        });
    }
};
