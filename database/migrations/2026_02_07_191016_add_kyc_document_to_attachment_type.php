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
        Schema::table('lead_attachments', function (Blueprint $table) {
            $table->enum('attachment_type', ['call_recording', 'document', 'image', 'link', 'other', 'kyc_document'])->default('other')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lead_attachments', function (Blueprint $table) {
            $table->enum('attachment_type', ['call_recording', 'document', 'image', 'link', 'other'])->default('other')->change();
        });
    }
};
