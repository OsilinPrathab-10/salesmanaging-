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
        Schema::table('leads', function (Blueprint $col) {
            $col->text('description')->nullable()->after('notes');
            $col->integer('ticket_size')->nullable()->after('description');
        });
    }
    public function down(): void
    {
        Schema::table('leads', function (Blueprint $col) {
            $col->dropColumn(['description', 'ticket_size']);
        });
    }
};
