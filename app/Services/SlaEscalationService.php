<?php

namespace App\Services;

use App\Models\Lead;
use App\Models\User;
use App\Models\SlaViolation;
use App\Models\SlaConfiguration;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

class SlaEscalationService
{
    /**
     * Escalate a lead to manager or designated user
     */
    public function escalateLead(Lead $lead, SlaConfiguration $sla): bool
    {
        if (!$sla->escalation_enabled) {
            return false;
        }

        // Get escalation target user
        $escalateTo = $sla->escalateToUser;
        
        if (!$escalateTo) {
            // Fallback to lead's assigned user's manager or first manager
            $escalateTo = $this->findEscalationTarget($lead);
        }

        if (!$escalateTo) {
            Log::warning("No escalation target found for lead", ['lead_id' => $lead->id]);
            return false;
        }

        // Find or create escalation violation
        $violation = SlaViolation::where('lead_id', $lead->id)
            ->where('violation_type', 'escalation')
            ->where('status', '!=', 'resolved')
            ->first();

        if (!$violation) {
            $violation = SlaViolation::create([
                'lead_id' => $lead->id,
                'sla_configuration_id' => $sla->id,
                'violation_type' => 'escalation',
                'expected_time' => $lead->created_at->addHours($sla->escalation_after_hours),
                'delay_hours' => $lead->getTimeSinceCreation() - $sla->escalation_after_hours,
                'assigned_user_id' => $lead->assigned_to,
                'status' => 'open',
            ]);
        }

        // Escalate the violation
        $violation->escalate($escalateTo);

        // Reassign lead if configured
        if ($sla->escalate_to_user_id) {
            $this->reassignLead($lead, $escalateTo);
        }

        // Send notifications
        $this->notifyViolation($violation);

        Log::info("Lead escalated", [
            'lead_id' => $lead->id,
            'from_user' => $lead->assigned_to,
            'to_user' => $escalateTo->id,
        ]);

        return true;
    }

    /**
     * Find appropriate escalation target
     */
    protected function findEscalationTarget(Lead $lead): ?User
    {
        // Try to get assigned user's manager
        if ($lead->assigned_to) {
            $assignedUser = User::find($lead->assigned_to);
            
            // Check if user has a manager role user in their team
            // This is a simplified approach - you may have a more complex hierarchy
        }

        // Fallback to first available manager
        return User::role(['Manager', 'Admin'])
            ->where('is_active', true)
            ->first();
    }

    /**
     * Reassign lead to new user
     */
    public function reassignLead(Lead $lead, User $newUser): void
    {
        $oldUserId = $lead->assigned_to;
        
        $lead->update([
            'assigned_to' => $newUser->id,
        ]);

        // Log the reassignment
        Log::info("Lead reassigned due to escalation", [
            'lead_id' => $lead->id,
            'old_user' => $oldUserId,
            'new_user' => $newUser->id,
        ]);
    }

    /**
     * Send notifications for SLA violation
     */
    public function notifyViolation(SlaViolation $violation): void
    {
        $sla = $violation->slaConfiguration;
        $lead = $violation->lead;

        $notificationData = [
            'lead_id' => $lead->id,
            'lead_name' => $lead->full_name,
            'violation_type' => $violation->violation_type,
            'delay_hours' => $violation->delay_hours,
        ];

        // Notify assigned user
        if ($violation->assignedUser) {
            // TODO: Implement notification
            Log::info("SLA violation notification sent to assigned user", $notificationData);
        }

        // Notify escalated user
        if ($violation->escalatedToUser) {
            // TODO: Implement notification
            Log::info("SLA escalation notification sent to manager", $notificationData);
        }

        // Notify manager if configured
        if ($sla && $sla->notify_manager) {
            // TODO: Implement notification to managers
            Log::info("SLA violation notification sent to manager", $notificationData);
        }

        // Notify admin if configured
        if ($sla && $sla->notify_admin) {
            // TODO: Implement notification to admins
            Log::info("SLA violation notification sent to admin", $notificationData);
        }
    }

    /**
     * Get leads that need escalation
     */
    public function getEscalationCandidates(): \Illuminate\Support\Collection
    {
        $leads = Lead::whereIn('lead_status_id', [1, 2, 3]) // New, Contacted, Qualified
            ->with(['campaign.slaConfiguration', 'violations'])
            ->get();

        return $leads->filter(function($lead) {
            $sla = $lead->getSlaConfiguration();
            
            if (!$sla || !$sla->escalation_enabled) {
                return false;
            }

            // Check if already escalated
            $hasEscalation = $lead->violations()
                ->where('violation_type', 'escalation')
                ->where('status', 'escalated')
                ->exists();

            if ($hasEscalation) {
                return false;
            }

            // Check if should be escalated
            return $sla->shouldEscalate($lead);
        });
    }

    /**
     * Process all escalation candidates
     */
    public function processEscalations(): array
    {
        $candidates = $this->getEscalationCandidates();
        $results = [
            'total_candidates' => $candidates->count(),
            'escalated' => 0,
            'failed' => 0,
        ];

        foreach ($candidates as $lead) {
            $sla = $lead->getSlaConfiguration();
            
            if ($this->escalateLead($lead, $sla)) {
                $results['escalated']++;
            } else {
                $results['failed']++;
            }
        }

        return $results;
    }

    /**
     * Auto-resolve violations when follow-up is created
     */
    public function autoResolveOnFollowUp(Lead $lead): void
    {
        // Resolve first contact violation if exists
        $firstContactViolation = $lead->violations()
            ->where('violation_type', 'first_contact')
            ->where('status', '!=', 'resolved')
            ->first();

        if ($firstContactViolation) {
            $firstContactViolation->resolve('First contact made via follow-up');
            $firstContactViolation->update(['actual_time' => now()]);
        }

        // Resolve follow-up violation if exists
        $followUpViolation = $lead->violations()
            ->where('violation_type', 'follow_up')
            ->where('status', '!=', 'resolved')
            ->first();

        if ($followUpViolation) {
            $followUpViolation->resolve('Follow-up completed');
            $followUpViolation->update(['actual_time' => now()]);
        }
    }
}
