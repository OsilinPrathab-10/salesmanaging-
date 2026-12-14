<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('campaigns', function (Blueprint $table) {
            // Google Forms specific field
            $table->string('google_form_id')->nullable()->after('facebook_form_id')
                ->comment('Google Form ID or a custom unique key to link form submissions to this campaign');
            $table->index('google_form_id');
        });
    }

    public function down(): void
    {
        Schema::table('campaigns', function (Blueprint $table) {
            $table->dropIndex(['google_form_id']);
            $table->dropColumn('google_form_id');
        });
    }
};
