<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Add a JSON column to store structured WhatsApp form responses
     * (finance_business_type, monthly_customers, collection_method, etc.)
     * that do not map to dedicated lead columns.
     */
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->json('additional_data')
                ->nullable()
                ->after('description')
                ->comment('Structured form responses from WhatsApp / other sources');
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->dropColumn('additional_data');
        });
    }
};
