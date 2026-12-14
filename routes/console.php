<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use App\Jobs\CleanupOldNotifications;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

// Schedule daily cleanup of old notifications (30+ days)
Schedule::job(new CleanupOldNotifications)->daily()->at('02:00');

// Send WhatsApp follow-up reminders every minute (30-minute window)
// This triggers the 'lead_followup_notification' WhatsApp template for follow-ups
// that are scheduled to happen in the next 30 minutes (and haven't been reminded yet).
Schedule::call(function () {
    Artisan::call('whatsapp:send-followup-reminders --window=30');
})->everyMinute();

// Send WhatsApp alerts for missed follow-ups every 15 minutes
// This triggers the 'follow_up_missed' WhatsApp template for follow-ups
// that are still pending after their scheduled time.
Schedule::call(function () {
    Artisan::call('whatsapp:send-missed-followup-alerts --grace=15');
})->everyFifteenMinutes();

// Send FCM push notification reminders to users 10 minutes before follow-up
Schedule::call(function () {
    Artisan::call('fcm:send-followup-reminders --window=10');
})->everyMinute();

// ── Customer Reminders ────────────────────────────────────────────────────────
// Send WhatsApp to sales user on the morning of the reminder date (10:00)
Schedule::call(function () {
    Artisan::call('whatsapp:send-customer-reminders');
})->dailyAt('10:00');

// Also send an advance warning the evening before (reminder_date - 1 day at 20:00)
Schedule::call(function () {
    Artisan::call('whatsapp:send-customer-reminders --days-ahead=1');
})->dailyAt('20:00');

// ── Stage SLA Overdue Processing ──────────────────────────────────────────────
// Daily job at midnight: calculates days_in_current_stage for every active lead
// and flags stage_overdue = true when the lead exceeds its stage SLA threshold.
// Uses --notify flag to also send FCM push notifications to assigned reps.
Schedule::call(function () {
    Artisan::call('sla:process-stage-overdue --notify');
})->dailyAt('00:05');
