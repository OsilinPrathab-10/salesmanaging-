<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('call_logs', function (Blueprint $table) {
            $table->enum('call_source', ['dialer', 'whatsapp', 'manual'])
                  ->default('dialer')
                  ->after('status')
                  ->comment('Source from which the call was made or received');
        });
    }

    public function down(): void
    {
        Schema::table('call_logs', function (Blueprint $table) {
            $table->dropColumn('call_source');
        });
    }
};
