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
        Schema::table('follow_ups', function (Blueprint $table) {
            $table->timestamp('last_fcm_sent_at')->nullable()->after('outcome');
            $table->boolean('alarm_scheduled_on_device')->default(false)->after('last_fcm_sent_at');
            $table->string('device_alarm_id')->nullable()->after('alarm_scheduled_on_device');
            $table->timestamp('admin_updated_at')->nullable()->after('device_alarm_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('follow_ups', function (Blueprint $table) {
            $table->dropColumn([
                'last_fcm_sent_at',
                'alarm_scheduled_on_device',
                'device_alarm_id',
                'admin_updated_at'
            ]);
        });
    }
};
