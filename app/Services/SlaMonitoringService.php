<?php

namespace App\Services;

use App\Models\Lead;
use App\Models\SlaViolation;
use App\Models\SlaConfiguration;
use App\Models\Campaign;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class SlaMonitoringService
{
    /**
     * Check all active leads for SLA compliance
     */
    public function checkAllLeads(): array
    {
        $results = [
            'total_checked' => 0,
            'violations_found' => 0,
            'violations_created' => 0,
        ];

        // Get all leads that are not converted or closed
        $leads = Lead::whereIn('lead_status_id', [1, 2, 3]) // New, Contacted, Qualified (Negotiation omitted as per current seeder)
            ->with(['campaign.slaConfiguration', 'followUps', 'violations'])
            ->get();

        $results['total_checked'] = $leads->count();

        foreach ($leads as $lead) {
            $violations = $this->checkLead($lead);
            $results['violations_found'] += count($violations);
            
            foreach ($violations as $violation) {
                if ($this->recordViolation($lead, $violation['type'], $violation)) {
                    $results['violations_created']++;
                }
            }
        }

        return $results;
    }

    /**
     * Check single lead for SLA compliance
     */
    public function checkLead(Lead $lead): array
    {
        $compliance = $lead->checkSlaCompliance();

        if (!$compliance['has_sla'] || $compliance['compliant']) {
            return [];
        }

        return $compliance['violations'];
    }

    /**
     * Record an SLA violation
     */
    public function recordViolation(Lead $lead, string $type, array $details): bool
    {
        // Check if violation already exists for this lead and type
        $existingViolation = SlaViolation::where('lead_id', $lead->id)
            ->where('violation_type', $type)
            ->where('status', '!=', 'resolved')
            ->first();

        if ($existingViolation) {
            // Update existing violation with new delay
            $existingViolation->update([
                'delay_hours' => $details['delay_hours'],
            ]);
            return false;
        }

        // Create new violation
        $sla = $lead->getSlaConfiguration();
        
        SlaViolation::create([
            'lead_id' => $lead->id,
            'sla_configuration_id' => $sla?->id,
            'violation_type' => $type,
            'expected_time' => $details['expected'],
            'actual_time' => null,
            'delay_hours' => $details['delay_hours'],
            'assigned_user_id' => $lead->assigned_to,
            'status' => 'open',
        ]);

        Log::info("SLA Violation recorded", [
            'lead_id' => $lead->id,
            'type' => $type,
            'delay_hours' => $details['delay_hours'],
        ]);

        return true;
    }

    /**
     * Get SLA compliance rate
     */
    public function getComplianceRate(?int $campaignId = null, ?int $userId = null): float
    {
        $query = Lead::whereIn('lead_status_id', [1, 2, 3]);

        if ($campaignId) {
            $campaign = Campaign::find($campaignId);
            $query->where('campaign_name', $campaign->name);
        }

        if ($userId) {
            $query->where('assigned_to', $userId);
        }

        $totalLeads = $query->count();

        if ($totalLeads === 0) {
            return 100.0;
        }

        // Count leads with open violations
        $leadsWithViolations = $query->whereHas('violations', function($q) {
            $q->where('status', '!=', 'resolved');
        })->count();

        $compliantLeads = $totalLeads - $leadsWithViolations;

        return round(($compliantLeads / $totalLeads) * 100, 2);
    }

    /**
     * Get violations by type
     */
    public function getViolationsByType(?int $campaignId = null): Collection
    {
        $query = SlaViolation::query();

        if ($campaignId) {
            $query->whereHas('lead', function($q) use ($campaignId) {
                $campaign = Campaign::find($campaignId);
                $q->where('campaign_name', $campaign->name);
            });
        }

        return $query->selectRaw('violation_type, COUNT(*) as count')
            ->groupBy('violation_type')
            ->get();
    }

    /**
     * Get leads at risk (approaching SLA deadline)
     */
    public function getLeadsAtRisk(int $warningHours = 2): Collection
    {
        $leads = Lead::whereIn('lead_status_id', [1, 2, 3])
            ->with(['campaign.slaConfiguration', 'followUps'])
            ->get();

        return $leads->filter(function($lead) use ($warningHours) {
            $sla = $lead->getSlaConfiguration();
            
            if (!$sla) {
                return false;
            }

            // Check if approaching first contact deadline
            if ($lead->followUps()->count() === 0) {
                $hoursSinceCreation = $lead->getTimeSinceCreation();
                $hoursRemaining = $sla->first_contact_hours - $hoursSinceCreation;
                
                if ($hoursRemaining > 0 && $hoursRemaining <= $warningHours) {
                    return true;
                }
            }

            // Check if approaching follow-up deadline
            $lastFollowUp = $lead->followUps()->latest()->first();
            if ($lastFollowUp) {
                $hoursSinceLastFollowUp = $lead->getTimeSinceLastFollowUp();
                $hoursRemaining = $sla->follow_up_hours - $hoursSinceLastFollowUp;
                
                if ($hoursRemaining > 0 && $hoursRemaining <= $warningHours) {
                    return true;
                }
            }

            return false;
        });
    }

    /**
     * Resolve violation when action is taken
     */
    public function resolveViolation(Lead $lead, string $type, string $notes = null): void
    {
        $violation = SlaViolation::where('lead_id', $lead->id)
            ->where('violation_type', $type)
            ->where('status', '!=', 'resolved')
            ->first();

        if ($violation) {
            $violation->resolve($notes ?? 'Action taken on lead');
            $violation->update(['actual_time' => now()]);
        }
    }

    /**
     * Get SLA statistics for dashboard
     */
    public function getDashboardStats(): array
    {
        $totalViolations = SlaViolation::count();
        $openViolations = SlaViolation::open()->count();
        $escalatedViolations = SlaViolation::escalated()->count();
        $resolvedViolations = SlaViolation::resolved()->count();

        $complianceRate = $this->getComplianceRate();
        $violationsByType = $this->getViolationsByType();
        $leadsAtRisk = $this->getLeadsAtRisk();

        return [
            'compliance_rate' => $complianceRate,
            'total_violations' => $totalViolations,
            'open_violations' => $openViolations,
            'escalated_violations' => $escalatedViolations,
            'resolved_violations' => $resolvedViolations,
            'violations_by_type' => $violationsByType,
            'leads_at_risk_count' => $leadsAtRisk->count(),
        ];
    }
}
