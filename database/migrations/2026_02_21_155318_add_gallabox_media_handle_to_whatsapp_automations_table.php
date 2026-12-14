<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('whatsapp_automations', function (Blueprint $table) {
            // Stores the Gallabox mediaHandle returned after uploading the image to their API.
            // This is used as the header media in template messages instead of a raw image URL.
            $table->string('gallabox_media_handle')->nullable()->after('image_path');
        });
    }

    public function down(): void
    {
        Schema::table('whatsapp_automations', function (Blueprint $table) {
            $table->dropColumn('gallabox_media_handle');
        });
    }
};
