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
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('primary_language_id')->nullable()->after('phone')->constrained('languages')->onDelete('set null');
            $table->foreignId('secondary_language_id')->nullable()->after('primary_language_id')->constrained('languages')->onDelete('set null');
            $table->foreignId('other_language_id')->nullable()->after('secondary_language_id')->constrained('languages')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['primary_language_id']);
            $table->dropForeign(['secondary_language_id']);
            $table->dropForeign(['other_language_id']);
            $table->dropColumn(['primary_language_id', 'secondary_language_id', 'other_language_id']);
        });
    }
};
