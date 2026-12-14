<?php

namespace App\Console\Commands;

use App\Models\FollowUp;
use App\Services\WhatsAppAutomationService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class SendMissedFollowUpAlerts extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'whatsapp:send-missed-followup-alerts
                            {--grace=15 : Grace period in minutes after scheduled_at before a follow-up is considered missed}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send WhatsApp alerts for follow-ups that are still pending past their scheduled time (missed follow-ups)';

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
        $graceMinutes = (int) $this->option('grace');

        $cutoff = Carbon::now()->subMinutes($graceMinutes);

        // Find follow-ups that:
        // - Are still "pending"
        // - Were scheduled to happen more than N minutes ago (i.e., missed)
        // - Have NOT yet had a missed-alert sent (whatsapp_missed_alert_sent_at is null)
        // - Are linked to a lead
        $followUps = FollowUp::with(['lead'])
            ->where('status', 'pending')
            ->where('scheduled_at', '<', $cutoff)
            ->whereNull('whatsapp_missed_alert_sent_at')
            ->whereNotNull('lead_id')
            ->get();

        if ($followUps->isEmpty()) {
            $this->info("No missed follow-up alerts to send.");
            return Command::SUCCESS;
        }

        $this->info("Found {$followUps->count()} missed follow-up(s).");
        $sent = 0;
        $failed = 0;

        /** @var FollowUp $followUp */
        foreach ($followUps as $followUp) {
            try {
                if (!$followUp->lead || !$followUp->lead->phone) {
                    Log::warning("SendMissedFollowUpAlerts: Skipping follow-up #{$followUp->id} — no lead phone.");
                    continue;
                }

                $result = $this->whatsappService->sendMissedFollowUpAlert($followUp);

                if ($result['success']) {
                    // Mark as sent so we don't send again
                    $followUp->update(['whatsapp_missed_alert_sent_at' => now()]);
                    $sent++;
                    $this->info("  ✓ Missed alert sent → Lead #{$followUp->lead_id} ({$followUp->lead->phone}) — was due at {$followUp->scheduled_at}");
                    Log::info("WhatsApp missed follow-up alert sent", [
                        'follow_up_id' => $followUp->id,
                        'lead_id' => $followUp->lead_id,
                        'scheduled_at' => $followUp->scheduled_at,
                    ]);
                } else {
                    $failed++;
                    $this->warn("  ✗ Failed → Lead #{$followUp->lead_id}: " . ($result['error'] ?? $result['message'] ?? 'Unknown error'));
                    Log::warning("WhatsApp missed follow-up alert failed", [
                        'follow_up_id' => $followUp->id,
                        'lead_id' => $followUp->lead_id,
                        'error' => $result['error'] ?? $result['message'] ?? 'Unknown',
                    ]);
                }
            } catch (\Exception $e) {
                $failed++;
                $this->error("  ✗ Exception for follow-up #{$followUp->id}: " . $e->getMessage());
                Log::error("SendMissedFollowUpAlerts exception", [
                    'follow_up_id' => $followUp->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $this->info("Done. Sent: {$sent}, Failed: {$failed}.");
        return Command::SUCCESS;
    }
}
