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
        Schema::table('whatsapp_messages', function (Blueprint $table) {
            // Add delivery_status column (separate from the existing 'status' enum)
            if (!Schema::hasColumn('whatsapp_messages', 'delivery_status')) {
                $table->string('delivery_status', 50)->nullable()->default('sent')->after('status');
            }

            // Add template_name column used by GallaboxService
            if (!Schema::hasColumn('whatsapp_messages', 'template_name')) {
                $table->string('template_name')->nullable()->after('delivery_status');
            }

            // Add variables column used by GallaboxService
            if (!Schema::hasColumn('whatsapp_messages', 'variables')) {
                $table->json('variables')->nullable()->after('template_name');
            }

            // Add external_message_id if not already present
            if (!Schema::hasColumn('whatsapp_messages', 'external_message_id')) {
                $table->string('external_message_id')->nullable()->after('variables');
            }

            // Add error_message if not already present
            if (!Schema::hasColumn('whatsapp_messages', 'error_message')) {
                $table->text('error_message')->nullable()->after('external_message_id');
            }
        });

        // Add index on delivery_status (safe — catches if already exists)
        try {
            Schema::table('whatsapp_messages', function (Blueprint $table) {
                $table->index('delivery_status', 'whatsapp_messages_delivery_status_index');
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
        Schema::table('whatsapp_messages', function (Blueprint $table) {
            try {
                $table->dropIndex('whatsapp_messages_delivery_status_index');
            } catch (\Exception $e) {
            }

            $cols = ['delivery_status', 'template_name', 'variables', 'external_message_id', 'error_message'];
            foreach ($cols as $col) {
                if (Schema::hasColumn('whatsapp_messages', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
