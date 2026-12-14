<?php

namespace App\Services;

use App\Models\FollowUp;
use App\Models\ScheduledAlarm;
use App\Services\FcmService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AlarmSchedulingService
{
    public function __construct(
        private FcmService $fcmService
    ) {
    }

    /**
     * Schedule alarm for a follow-up.
     *
     * @param FollowUp $followUp Follow-up instance
     * @return array Result with success status
     */
    public function scheduleAlarm(FollowUp $followUp): array
    {
        try {
            if (!$followUp->scheduled_at) {
                return [
                    'success' => true,
                    'message' => 'No alarm scheduled (no date provided)',
                ];
            }

            DB::beginTransaction();

            $alarmTime = Carbon::parse($followUp->scheduled_at);
            $earlyAlarmTime = $this->calculateEarlyAlarmTime($alarmTime);

            // Create main alarm record
            $mainAlarm = ScheduledAlarm::create([
                'follow_up_id' => $followUp->id,
                'user_id' => $followUp->user_id,
                'alarm_time' => $alarmTime,
                'early_alarm_time' => $earlyAlarmTime,
                'alarm_type' => 'main',
                'delivery_status' => 'pending',
            ]);

            // Send FCM notification
            $fcmResult = $this->fcmService->sendAlarmScheduleNotification(
                $followUp->user_id,
                $followUp
            );

            if ($fcmResult['success']) {
                $mainAlarm->markAsSent($fcmResult['message_id'] ?? null);

                $followUp->update([
                    'last_fcm_sent_at' => now(),
                ]);

                DB::commit();

                return [
                    'success' => true,
                    'alarm_id' => $mainAlarm->id,
                    'message' => 'Alarm scheduled and FCM sent successfully',
                ];
            }

            // FCM failed
            $mainAlarm->markAsFailed($fcmResult['error'] ?? 'Unknown error');
            DB::commit();

            return [
                'success' => false,
                'error' => $fcmResult['error'] ?? 'Failed to send FCM',
            ];

        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Failed to schedule alarm', [
                'follow_up_id' => $followUp->id,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Update alarm time for a follow-up.
     *
     * @param FollowUp $followUp Follow-up instance
     * @param Carbon $newTime New alarm time
     * @return array Result
     */
    public function updateAlarmTime(FollowUp $followUp, ?Carbon $newTime): array
    {
        try {
            if (!$newTime) {
                $followUp->update([
                    'scheduled_at' => null,
                    'admin_updated_at' => now(),
                ]);
                $this->cancelAlarm($followUp);
                return [
                    'success' => true,
                    'message' => 'Alarm cancelled (no date provided)',
                ];
            }
            DB::beginTransaction();

            // Update follow-up scheduled time
            $followUp->update([
                'scheduled_at' => $newTime,
                'admin_updated_at' => now(),
            ]);

            // Create new alarm record for the updated time
            $result = $this->scheduleAlarm($followUp);

            DB::commit();

            return $result;

        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Failed to update alarm time', [
                'follow_up_id' => $followUp->id,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Snooze an alarm.
     *
     * @param FollowUp $followUp Follow-up instance
     * @param int $minutes Snooze duration in minutes
     * @return array Result
     */
    public function snoozeAlarm(FollowUp $followUp, int $minutes = 10): array
    {
        try {
            DB::beginTransaction();

            $newAlarmTime = Carbon::now()->addMinutes($minutes);

            // Update follow-up scheduled time
            $followUp->update([
                'scheduled_at' => $newAlarmTime,
            ]);

            // Create snooze alarm record
            $snoozeAlarm = ScheduledAlarm::create([
                'follow_up_id' => $followUp->id,
                'user_id' => $followUp->user_id,
                'alarm_time' => $newAlarmTime,
                'alarm_type' => 'snooze',
                'delivery_status' => 'pending',
            ]);

            // Send FCM for snoozed alarm
            $fcmResult = $this->fcmService->sendAlarmScheduleNotification(
                $followUp->user_id,
                $followUp
            );

            if ($fcmResult['success']) {
                $snoozeAlarm->markAsSent($fcmResult['message_id'] ?? null);
                $snoozeAlarm->incrementSnooze();

                $followUp->update([
                    'last_fcm_sent_at' => now(),
                ]);

                DB::commit();

                return [
                    'success' => true,
                    'alarm_id' => $snoozeAlarm->id,
                    'new_alarm_time' => $newAlarmTime->format('Y-m-d H:i:s'),
                    'message' => "Alarm snoozed for {$minutes} minutes",
                ];
            }

            $snoozeAlarm->markAsFailed($fcmResult['error'] ?? 'Unknown error');
            DB::commit();

            return [
                'success' => false,
                'error' => $fcmResult['error'] ?? 'Failed to send FCM for snooze',
            ];

        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Failed to snooze alarm', [
                'follow_up_id' => $followUp->id,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Cancel all alarms for a follow-up.
     *
     * @param FollowUp $followUp Follow-up instance
     * @return bool Success status
     */
    public function cancelAlarm(FollowUp $followUp): bool
    {
        try {
            ScheduledAlarm::where('follow_up_id', $followUp->id)
                ->where('delivery_status', 'pending')
                ->update(['delivery_status' => 'cancelled']);

            return true;
        } catch (\Exception $e) {
            Log::error('Failed to cancel alarm', [
                'follow_up_id' => $followUp->id,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Calculate early alarm time (10 minutes before main alarm).
     *
     * @param Carbon $alarmTime Main alarm time
     * @return Carbon Early alarm time
     */
    public function calculateEarlyAlarmTime(Carbon $alarmTime): Carbon
    {
        return $alarmTime->copy()->subMinutes(10);
    }
}
