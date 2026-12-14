<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('whatsapp_automations', function (Blueprint $table) {
            // Stores the path to an admin-uploaded image for this template's header
            $table->string('image_path')->nullable()->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('whatsapp_automations', function (Blueprint $table) {
            $table->dropColumn('image_path');
        });
    }
};
