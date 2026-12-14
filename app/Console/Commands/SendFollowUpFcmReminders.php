<?php

namespace App\Console\Commands;

use App\Models\FollowUp;
use App\Services\FcmService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class SendFollowUpFcmReminders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'fcm:send-followup-reminders
                            {--window=10 : Minutes before follow-up to send the reminder}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send FCM reminder notifications to users for follow-ups scheduled within the next N minutes';

    public function __construct(
        private FcmService $fcmService
    ) {
        parent::__construct();
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $windowMinutes = (int) $this->option('window');

        $now = Carbon::now();
        $windowEnd = $now->copy()->addMinutes($windowMinutes);

        // Find pending follow-ups scheduled within the reminder window
        // that have NOT yet had their FCM reminder sent
        $followUps = FollowUp::with(['lead', 'user'])
            ->where('status', 'pending')
            ->whereBetween('scheduled_at', [$now, $windowEnd])
            ->whereNull('fcm_reminder_sent_at') // Only send once
            ->get();

        if ($followUps->isEmpty()) {
            $this->info("No follow-up FCM reminders to send.");
            return Command::SUCCESS;
        }

        $this->info("Found {$followUps->count()} follow-up(s) to remind via FCM.");
        $sent = 0;
        $failed = 0;

        foreach ($followUps as $followUp) {
            /** @var \App\Models\FollowUp $followUp */
            try {
                if (!$followUp->user_id) {
                    Log::warning("SendFollowUpFcmReminders: Skipping follow-up #{$followUp->id} — no assigned user.");
                    continue;
                }

                $followUpTime = Carbon::parse($followUp->scheduled_at)->format('M d, Y \a\t h:i A');

                $result = $this->fcmService->sendFollowUpReminder(
                    $followUp->user_id,
                    $followUp,
                    true // isEarly = true since it's "before"
                );

                if ($result['success']) {
                    // Mark as sent so we don't send again
                    $followUp->update(['fcm_reminder_sent_at' => now(), 'last_fcm_sent_at' => now()]);
                    $sent++;
                    $this->info("  ✓ FCM reminder sent → User #{$followUp->user_id} for Lead #{$followUp->lead_id} — {$followUpTime}");
                    Log::info("FCM follow-up reminder sent", [
                        'follow_up_id' => $followUp->id,
                        'user_id' => $followUp->user_id,
                        'lead_id' => $followUp->lead_id,
                        'scheduled_at' => $followUp->scheduled_at,
                    ]);
                } else {
                    $failed++;
                    $this->warn("  ✗ Failed → User #{$followUp->user_id}: " . ($result['error'] ?? 'Unknown error'));
                    Log::warning("FCM follow-up reminder failed", [
                        'follow_up_id' => $followUp->id,
                        'user_id' => $followUp->user_id,
                        'error' => $result['error'] ?? 'Unknown',
                    ]);
                }
            } catch (\Exception $e) {
                $failed++;
                $this->error("  ✗ Exception for follow-up #{$followUp->id}: " . $e->getMessage());
                Log::error("SendFollowUpFcmReminders exception", [
                    'follow_up_id' => $followUp->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $this->info("Done. Sent: {$sent}, Failed: {$failed}.");
        return Command::SUCCESS;
    }
}
