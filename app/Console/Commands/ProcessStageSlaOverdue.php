<?php

namespace App\Console\Commands;

use App\Models\Lead;
use App\Models\LeadStatus;
use App\Models\StageSlaConfig;
use App\Models\User;
use App\Notifications\StageSlaOverdueNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProcessStageSlaOverdue extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sla:process-stage-overdue
                            {--dry-run : Preview changes without saving}
                            {--notify : Send FCM push notifications to assigned reps}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Evaluate per-stage SLA thresholds and flag overdue leads. Run daily.';

    public function handle(): int
    {
        $isDryRun  = $this->option('dry-run');
        $doNotify  = $this->option('notify');

        $this->info('Processing per-stage SLA overdue flags...');

        // Load all active SLA configs keyed by lead_status_id
        $configs = StageSlaConfig::getAllActive();

        if ($configs->isEmpty()) {
            $this->warn('No active stage SLA configurations found. Nothing to process.');
            return Command::SUCCESS;
        }

        $this->info("Found {$configs->count()} active stage SLA config(s).");

        // Slugs of excluded statuses (converted/lost/spam leads should not be flagged)
        $excludedSlugs  = ['converted', 'mark-as-lost', 'spam-junk'];
        $excludedParentIds = LeadStatus::whereIn('slug', $excludedSlugs)->pluck('id');
        $excludedStatusIds = LeadStatus::whereIn('parent_id', $excludedParentIds)
            ->orWhereIn('id', $excludedParentIds)
            ->pluck('id');

        $overdueCount = 0;
        $clearedCount = 0;
        $notifiedCount = 0;

        // Process in chunks to handle large datasets
        Lead::whereNull('deleted_at')
            ->whereNotIn('lead_status_id', $excludedStatusIds)
            ->whereIn('lead_status_id', $configs->keys())
            ->with(['assignedUser', 'status'])
            ->chunkById(200, function ($leads) use (
                $configs, $isDryRun, $doNotify,
                &$overdueCount, &$clearedCount, &$notifiedCount
            ) {
                foreach ($leads as $lead) {
                    $config = $configs->get($lead->lead_status_id);
                    if (! $config) {
                        continue;
                    }

                    $isOverdue = $config->isOverdue($lead);
                    $wasOverdue = (bool) $lead->stage_overdue;

                    if ($isOverdue && ! $wasOverdue) {
                        // Newly overdue lead
                        $overdueCount++;
                        $daysInStage = $lead->days_in_current_stage;

                        $this->line(sprintf(
                            '  [OVERDUE] Lead #%d "%s" → Stage: %s | %d days (threshold: %d)',
                            $lead->id,
                            $lead->full_name,
                            $lead->status?->name ?? 'Unknown',
                            $daysInStage,
                            $config->alert_days
                        ));

                        if (! $isDryRun) {
                            $lead->timestamps = false;
                            $lead->stage_overdue = true;
                            $lead->save();

                            // Send FCM push notification if requested
                            if ($doNotify && $lead->assignedUser) {
                                $this->sendOverdueNotification($lead, $config, $daysInStage);
                                $notifiedCount++;
                            }
                        }
                    } elseif (! $isOverdue && $wasOverdue) {
                        // Lead moved to a new stage — clear overdue flag
                        $clearedCount++;
                        if (! $isDryRun) {
                            $lead->timestamps = false;
                            $lead->stage_overdue = false;
                            $lead->save();
                        }
                    }
                }
            });

        // Also clear overdue flag for leads that are now in a status with no SLA config
        if (! $isDryRun) {
            $affected = Lead::whereNull('deleted_at')
                ->where('stage_overdue', true)
                ->whereNotIn('lead_status_id', $configs->keys())
                ->update(['stage_overdue' => false]);

            if ($affected > 0) {
                $this->line("  Cleared overdue flag for {$affected} lead(s) no longer in a configured stage.");
            }
        }

        $this->newLine();
        $this->info("✓ Done.");
        $this->table(
            ['Metric', 'Count'],
            [
                ['Newly flagged overdue', $overdueCount],
                ['Overdue flags cleared', $clearedCount],
                ['Notifications sent',   $notifiedCount],
            ]
        );

        if ($isDryRun) {
            $this->warn('[DRY RUN] No changes were saved.');
        }

        Log::info('sla:process-stage-overdue', [
            'overdue_flagged' => $overdueCount,
            'overdue_cleared' => $clearedCount,
            'notifications'   => $notifiedCount,
            'dry_run'         => $isDryRun,
        ]);

        return Command::SUCCESS;
    }

    /**
     * Send an FCM push notification to the assigned rep (and optionally manager).
     */
    protected function sendOverdueNotification(Lead $lead, StageSlaConfig $config, int $daysInStage): void
    {
        try {
            $assignedUser = $lead->assignedUser;
            if (! $assignedUser) {
                return;
            }

            $title   = 'SLA Overdue — Action Required';
            $message = sprintf(
                'Lead "%s" has been in "%s" for %d day(s) (SLA: %d day(s)). Please follow up.',
                $lead->full_name,
                $lead->status?->name ?? 'current stage',
                $daysInStage,
                $config->target_days
            );

            $payload = [
                'type'    => 'sla_overdue',
                'lead_id' => $lead->id,
            ];
            
            $stageName = $lead->status?->name ?? 'current stage';
            $notification = new StageSlaOverdueNotification($lead, $daysInStage, $config->target_days, $stageName, false);
            
            // Send Database Notification to Assigned User
            $assignedUser->notify($notification);

            // Use existing FCM helper if available
            if (function_exists('sendFcmNotification')) {
                sendFcmNotification($assignedUser->id, $title, $message, $payload);
            } elseif (class_exists(\App\Services\FcmService::class)) {
                app(\App\Services\FcmService::class)->sendToUser($assignedUser->id, $title, $message, $payload);
            }

            // Notify manager if configured
            if ($config->notify_manager) {
                $manager = $assignedUser->manager ?? null; // adjust to your User model
                if ($manager) {
                    $managerNotification = new StageSlaOverdueNotification($lead, $daysInStage, $config->target_days, $stageName, true);
                    $manager->notify($managerNotification);
                    if (function_exists('sendFcmNotification')) {
                        sendFcmNotification($manager->id, $title, "[Manager Alert] {$message}", $payload);
                    }
                }
            }

            // Notify specific user if configured
            if ($config->notify_user_id) {
                $specificUser = User::find($config->notify_user_id);
                if ($specificUser) {
                    $specificNotification = new StageSlaOverdueNotification($lead, $daysInStage, $config->target_days, $stageName, true);
                    $specificUser->notify($specificNotification);
                }
                
                if (function_exists('sendFcmNotification')) {
                    sendFcmNotification($config->notify_user_id, $title, "[SLA Alert] {$message}", $payload);
                } elseif (class_exists(\App\Services\FcmService::class)) {
                    app(\App\Services\FcmService::class)->sendToUser($config->notify_user_id, $title, "[SLA Alert] {$message}", $payload);
                }
            }
        } catch (\Throwable $e) {
            Log::warning('sla:process-stage-overdue notification failed', [
                'lead_id' => $lead->id,
                'error'   => $e->getMessage(),
            ]);
        }
    }
}
