<?php

namespace App\Console\Commands;

use App\Models\CustomerReminder;
use App\Services\GallaboxService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Runs on a schedule (e.g. daily at 08:00).
 * Finds all active customer reminders whose reminder_date is today or earlier,
 * that haven't had a WhatsApp message sent yet, and sends a WhatsApp alert
 * to the SALES USER's phone number (not the customer's).
 *
 * WhatsApp template name: customer_reminder_alert
 * Expected template variables (in order):
 *   {{1}} - Sales user first name
 *   {{2}} - Customer name
 *   {{3}} - Customer phone
 *   {{4}} - Reminder date (readable)
 *   {{5}} - Amount (or "N/A")
 *   {{6}} - Notes (or "—")
 */
class SendCustomerReminderWhatsApp extends Command
{
    protected $signature = 'whatsapp:send-customer-reminders
                            {--days-ahead=0 : Also include reminders N days in the future (0 = only today/overdue)}
                            {--dry-run      : Log what would be sent without actually sending}';

    protected $description = 'Send WhatsApp reminders to sales users for due customer payment/follow-up dates';

    public function __construct(private GallaboxService $gallabox)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $daysAhead = (int) $this->option('days-ahead');
        $dryRun    = (bool) $this->option('dry-run');

        $cutoffDate = Carbon::today()->addDays($daysAhead);

        // Fetch pending reminders: active, not yet whatsapp'd, due on or before cutoff
        $reminders = CustomerReminder::with(['customer.product', 'user'])
            ->active()
            ->whereNull('whatsapp_sent_at')
            ->whereDate('reminder_date', '<=', $cutoffDate)
            ->get();

        if ($reminders->isEmpty()) {
            $this->info('No customer reminders to send.');
            return Command::SUCCESS;
        }

        $this->info("Found {$reminders->count()} reminder(s) to process.");

        $sent   = 0;
        $failed = 0;
        $skipped = 0;

        foreach ($reminders as $reminder) {
            $user     = $reminder->user;
            $customer = $reminder->customer;

            // Guard: skip if user or customer missing, or user has no phone
            if (!$user || !$customer) {
                $this->warn("  ⚠ Reminder #{$reminder->id} — missing user or customer. Skipping.");
                Log::warning('SendCustomerReminderWhatsApp: missing relationship', ['reminder_id' => $reminder->id]);
                $skipped++;
                continue;
            }

            if (empty($user->phone)) {
                $this->warn("  ⚠ Reminder #{$reminder->id} — user #{$user->id} has no phone. Skipping.");
                Log::warning('SendCustomerReminderWhatsApp: user has no phone', [
                    'reminder_id' => $reminder->id,
                    'user_id'     => $user->id,
                ]);
                $skipped++;
                continue;
            }

            // Build template variables
            $userFirstName   = explode(' ', trim($user->name))[0];
            $reminderDate    = Carbon::parse($reminder->reminder_date)->format('d M Y');
            
            // Calculate pending amount: total_amount - paid_amount
            $pendingAmount          = ($customer->total_amount ?? 0) - ($customer->paid_amount ?? 0);
            $pendingAmountFormatted = '₹' . number_format((float) $pendingAmount, 2);
            $notes                  = $reminder->notes ?: '—';

            // Variable mapping for template (Matches user request):
            // {{1}} - customer_name
            // {{2}} - pending_amount
            // {{3}} - notes
            $variables = [
                $customer->name,            // {{1}}
                $pendingAmountFormatted,    // {{2}}
                $notes,                     // {{3}}
            ];

            $templateName = config('services.gallabox.customer_reminder_template', 'customer_reminder_alert');

            $this->line("  → Sending to {$user->name} ({$user->phone}) for customer {$customer->name}");

            if ($dryRun) {
                $this->info("  [DRY RUN] Would send template '{$templateName}' with vars: " . implode(', ', $variables));
                $sent++;
                continue;
            }

            try {
                $result = $this->gallabox->sendTemplateMessage(
                    $user->phone,        // ← send to SALES USER's phone
                    $templateName,
                    $variables
                    // No lead_id since this is a customer reminder, not a lead event
                );

                if ($result['success']) {
                    $reminder->update(['whatsapp_sent_at' => now()]);
                    $sent++;
                    $this->info("  ✓ Sent → {$user->name} for customer {$customer->name}");
                    Log::info('CustomerReminderWhatsApp sent', [
                        'reminder_id' => $reminder->id,
                        'user_id'     => $user->id,
                        'customer_id' => $customer->id,
                        'date'        => $reminderDate,
                    ]);
                } else {
                    $failed++;
                    $errorMsg = $result['message'] ?? $result['error'] ?? 'Unknown error';
                    $this->warn("  ✗ Failed → {$user->name}: {$errorMsg}");
                    Log::warning('CustomerReminderWhatsApp failed', [
                        'reminder_id' => $reminder->id,
                        'user_id'     => $user->id,
                        'error'       => $errorMsg,
                    ]);
                }
            } catch (\Exception $e) {
                $failed++;
                $this->error("  ✗ Exception → reminder #{$reminder->id}: " . $e->getMessage());
                Log::error('CustomerReminderWhatsApp exception', [
                    'reminder_id' => $reminder->id,
                    'error'       => $e->getMessage(),
                ]);
            }
        }

        $this->info("Done. Sent: {$sent}, Failed: {$failed}, Skipped: {$skipped}.");
        return Command::SUCCESS;
    }
}
