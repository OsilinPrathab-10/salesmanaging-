<?php

namespace App\Console\Commands;

use App\Models\FollowUp;
use App\Services\WhatsAppAutomationService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class SendFollowUpWhatsAppReminders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'whatsapp:send-followup-reminders
                            {--window=30 : Minutes before follow-up to send the reminder}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send WhatsApp reminder messages to leads for follow-ups scheduled within the next N minutes';

    public function __construct(
        private WhatsAppAutomationService $whatsappService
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
        // that have NOT yet had their WhatsApp reminder sent
        $followUps = FollowUp::with(['lead'])
            ->where('status', 'pending')
            ->whereBetween('scheduled_at', [$now, $windowEnd])
            ->whereNull('whatsapp_reminder_sent_at') // Only send once
            ->whereNotNull('lead_id') // Must be linked to a lead
            ->get();

        if ($followUps->isEmpty()) {
            $this->info("No follow-up reminders to send.");
            return Command::SUCCESS;
        }

        $this->info("Found {$followUps->count()} follow-up(s) to remind.");
        $sent = 0;
        $failed = 0;

        foreach ($followUps as $followUp) {
            try {
                if (!$followUp->lead || !$followUp->lead->phone) {
                    Log::warning("SendFollowUpWhatsAppReminders: Skipping follow-up #{$followUp->id} — no lead phone.");
                    continue;
                }

                $followUpTime = Carbon::parse($followUp->scheduled_at)->format('M d, Y \a\t h:i A');

                $result = $this->whatsappService->sendFollowUpReminder($followUp);

                if ($result['success']) {
                    // Mark as sent so we don't send again
                    $followUp->update(['whatsapp_reminder_sent_at' => now()]);
                    $sent++;
                    $this->info("  ✓ Reminder sent → Lead #{$followUp->lead_id} ({$followUp->lead->phone}) — {$followUpTime}");
                    Log::info("WhatsApp follow-up reminder sent", [
                        'follow_up_id' => $followUp->id,
                        'lead_id' => $followUp->lead_id,
                        'scheduled_at' => $followUp->scheduled_at,
                    ]);
                } else {
                    $failed++;
                    $this->warn("  ✗ Failed → Lead #{$followUp->lead_id}: " . ($result['error'] ?? $result['message'] ?? 'Unknown error'));
                    Log::warning("WhatsApp follow-up reminder failed", [
                        'follow_up_id' => $followUp->id,
                        'lead_id' => $followUp->lead_id,
                        'error' => $result['error'] ?? $result['message'] ?? 'Unknown',
                    ]);
                }
            } catch (\Exception $e) {
                $failed++;
                $this->error("  ✗ Exception for follow-up #{$followUp->id}: " . $e->getMessage());
                Log::error("SendFollowUpWhatsAppReminders exception", [
                    'follow_up_id' => $followUp->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $this->info("Done. Sent: {$sent}, Failed: {$failed}.");
        return Command::SUCCESS;
    }
}
