<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SlaConfiguration extends Model
{
    use HasFactory;

    protected $fillable = [
        'campaign_id',
        'first_contact_hours',
        'follow_up_hours',
        'max_follow_ups',
        'escalation_enabled',
        'escalation_after_hours',
        'escalate_to_user_id',
        'notify_manager',
        'notify_admin',
    ];

    protected $casts = [
        'escalation_enabled' => 'boolean',
        'notify_manager' => 'boolean',
        'notify_admin' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the campaign this SLA belongs to
     */
    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    /**
     * Get the user to escalate to
     */
    public function escalateToUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'escalate_to_user_id');
    }

    /**
     * Get all violations for this SLA configuration
     */
    public function violations()
    {
        return $this->hasMany(SlaViolation::class);
    }

    /**
     * Check if first contact is overdue for a lead
     */
    public function isFirstContactOverdue(Lead $lead): bool
    {
        // If lead already has follow-ups, first contact was made
        if ($lead->followUps()->count() > 0) {
            return false;
        }

        $hoursSinceCreation = $lead->created_at->diffInHours(now());
        return $hoursSinceCreation > $this->first_contact_hours;
    }

    /**
     * Check if follow-up is overdue for a lead
     */
    public function isFollowUpOverdue(Lead $lead): bool
    {
        $lastFollowUp = $lead->followUps()->latest()->first();
        
        if (!$lastFollowUp) {
            return false;
        }

        $hoursSinceLastFollowUp = $lastFollowUp->created_at->diffInHours(now());
        return $hoursSinceLastFollowUp > $this->follow_up_hours;
    }

    /**
     * Check if lead should be escalated
     */
    public function shouldEscalate(Lead $lead): bool
    {
        if (!$this->escalation_enabled) {
            return false;
        }

        $hoursSinceCreation = $lead->created_at->diffInHours(now());
        return $hoursSinceCreation > $this->escalation_after_hours;
    }

    /**
     * Get time remaining until first contact deadline
     */
    public function getFirstContactDeadline(Lead $lead): \Carbon\Carbon
    {
        return $lead->created_at->addHours($this->first_contact_hours);
    }

    /**
     * Get time remaining until follow-up deadline
     */
    public function getFollowUpDeadline(Lead $lead): ?\Carbon\Carbon
    {
        $lastFollowUp = $lead->followUps()->latest()->first();
        
        if (!$lastFollowUp) {
            return null;
        }

        return $lastFollowUp->created_at->addHours($this->follow_up_hours);
    }
}

