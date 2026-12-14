<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Check if error_message column exists before adding
        if (!Schema::hasColumn('whatsapp_messages', 'error_message')) {
            Schema::table('whatsapp_messages', function (Blueprint $table) {
                $table->text('error_message')->nullable()->after('read_at');
            });
        }

        // Rename whatsapp_message_id to external_message_id if not already renamed
        if (
            Schema::hasColumn('whatsapp_messages', 'whatsapp_messages', 'whatsapp_message_id') &&
            !Schema::hasColumn('whatsapp_messages', 'external_message_id')
        ) {
            Schema::table('whatsapp_messages', function (Blueprint $table) {
                $table->renameColumn('whatsapp_message_id', 'external_message_id');
            });
        }

        // Add indexes - Laravel will skip if they already exist
        try {
            Schema::table('whatsapp_messages', function (Blueprint $table) {
                $table->index('delivery_status', 'whatsapp_messages_delivery_status_index');
            });
        } catch (\Exception $e) {
            // Index already exists, skip
        }

        try {
            Schema::table('whatsapp_messages', function (Blueprint $table) {
                $table->index(['lead_id', 'created_at'], 'whatsapp_messages_lead_id_created_at_index');
            });
        } catch (\Exception $e) {
            // Index already exists, skip
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        try {
            Schema::table('whatsapp_messages', function (Blueprint $table) {
                $table->dropIndex('whatsapp_messages_delivery_status_index');
            });
        } catch (\Exception $e) {
            // Index doesn't exist, skip
        }

        try {
            Schema::table('whatsapp_messages', function (Blueprint $table) {
                $table->dropIndex('whatsapp_messages_lead_id_created_at_index');
            });
        } catch (\Exception $e) {
            // Index doesn't exist, skip
        }

        if (
            Schema::hasColumn('whatsapp_messages', 'external_message_id') &&
            !Schema::hasColumn('whatsapp_messages', 'whatsapp_message_id')
        ) {
            Schema::table('whatsapp_messages', function (Blueprint $table) {
                $table->renameColumn('external_message_id', 'whatsapp_message_id');
            });
        }

        if (Schema::hasColumn('whatsapp_messages', 'error_message')) {
            Schema::table('whatsapp_messages', function (Blueprint $table) {
                $table->dropColumn('error_message');
            });
        }
    }
};
