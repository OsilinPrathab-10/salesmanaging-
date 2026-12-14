<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Scopes\TeamAccessScope;
use App\Models\Team;

class Lead extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'full_name',
        'phone',
        'email',
        'facebook_leadgen_id',
        'source_platform',
        'source_url',
        'campaign_id',
        'campaign_name',
        'ad_name',
        'utm_source',
        'utm_campaign',
        'utm_medium',
        'utm_term',
        'utm_content',
        'fbclid',
        'lead_status_id',
        'assigned_to',
        'priority',
        'location',
        'city',
        'city_id',
        'state',
        'state_id',
        'country',
        'language',
        'language_id',
        'product_id',
        'interested_product',
        'notes',
        'pincode',
        'device_type',
        'ip_address',
        // Block and Report fields
        'is_blocked',
        'blocked_at',
        'blocked_by',
        'block_reason',
        'is_reported',
        'reported_at',
        'reported_by',
        'assigned_at',
        'reassigned_at',
        'is_contact_saved',
        'is_proper',
        'sub_status_id',
        'description',
        'ticket_size',
        'reentry_count',
        'additional_data',
        'status_updated_at',
        'team_id',
        'is_outsource',
        // Stage SLA tracking
        'stage_entry_date',
        'stage_overdue',
        'stage_change_count',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'blocked_at' => 'datetime',
        'reported_at' => 'datetime',
        'is_blocked' => 'boolean',
        'is_reported' => 'boolean',
        'is_contact_saved' => 'boolean',
        'is_proper' => 'boolean',
        'assigned_at' => 'datetime',
        'reassigned_at' => 'datetime',
        'status_updated_at' => 'datetime',
        'deleted_at' => 'datetime',
        'ticket_size' => 'integer',
        'reentry_count' => 'integer',
        'additional_data' => 'array',
        'is_outsource' => 'boolean',
        // Stage SLA tracking
        'stage_entry_date' => 'datetime',
        'stage_overdue' => 'boolean',
        'stage_change_count' => 'integer',
    ];

    /**
     * Auto-stamp status_updated_at whenever lead_status_id changes.
     */
    protected static function booted(): void
    {
        static::addGlobalScope(new TeamAccessScope);

        static::updating(function (self $lead) {
            if ($lead->isDirty('lead_status_id')) {
                $now = now();
                $lead->status_updated_at = $now;
                // Track stage entry time for per-stage SLA
                $lead->stage_entry_date = $now;
                // Increment stage change counter (used for "never touched" detection)
                $lead->stage_change_count = (int) $lead->stage_change_count + 1;
                // Reset overdue flag — daily job will re-evaluate
                $lead->stage_overdue = false;
            }
        });

        static::creating(function (self $lead) {
            // Record the time the lead entered its first stage
            $lead->stage_entry_date = $lead->stage_entry_date ?? now();
            $lead->stage_change_count = $lead->stage_change_count ?? 0;
            $lead->stage_overdue = false;
        });
    }

    /**
     * Get the language of this lead
     */
    public function languageRelation(): BelongsTo
    {
        return $this->belongsTo(Language::class, 'language_id');
    }

    /**
     * Get the user assigned to this lead
     */
    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /**
     * Get the status of this lead
     */
    public function status(): BelongsTo
    {
        return $this->belongsTo(LeadStatus::class, 'lead_status_id');
    }

    /**
     * Get the sub-status of this lead
     */
    public function subStatus(): BelongsTo
    {
        return $this->belongsTo(LeadStatus::class, 'sub_status_id');
    }

    /**
     * Get the per-stage SLA configuration for the lead's current status
     */
    public function stageSlaConfig()
    {
        return $this->hasOneThrough(
            \App\Models\StageSlaConfig::class,
            LeadStatus::class,
            'id',              // lead_statuses.id
            'lead_status_id',  // stage_sla_configs.lead_status_id
            'lead_status_id',  // leads.lead_status_id
            'id'               // lead_statuses.id
        );
    }

    /**
     * How many days has this lead spent in its current stage.
     */
    public function getDaysInCurrentStageAttribute(): int
    {
        $entry = $this->stage_entry_date ?? $this->created_at;
        return (int) ($entry ? $entry->diffInDays(now()) : 0);
    }

    /**
     * Get all follow-ups for this lead
     */
    public function followUps(): HasMany
    {
        return $this->hasMany(FollowUp::class);
    }

    /**
     * Get the last follow-up record as a relationship
     */
    public function lastFollowUp(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(FollowUp::class)->latestOfMany();
    }

    /**
     * Get all call logs for this lead
     */
    public function callLogs(): HasMany
    {
        return $this->hasMany(CallLog::class)->orderBy('called_at');
    }

    /**
     * The very first call recorded in CallLog for this lead (used for "Time to First Call").
     */
    public function firstCallLog(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(CallLog::class, 'lead_id')->oldestOfMany('called_at');
    }

    /**
     * The most recent call recorded in CallLog for this lead.
     */
    public function latestCallLog(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(CallLog::class, 'lead_id')->latestOfMany('called_at');
    }

    /**
     * Get all WhatsApp messages for this lead
     */
    public function whatsappMessages(): HasMany
    {
        return $this->hasMany(WhatsappMessage::class);
    }

    /**
     * Get assignment history for this lead
     */
    public function assignments(): HasMany
    {
        return $this->hasMany(LeadAssignment::class);
    }

    /**
     * Get audit logs for this lead
     */
    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'model_id')
            ->where('model_type', self::class);
    }

    /**
     * Get conversion record if exists
     */
    public function conversion(): BelongsTo
    {
        return $this->belongsTo(Conversion::class);
    }

    /**
     * Get all attachments for this lead
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(LeadAttachment::class);
    }

    /**
     * Get all revenue records for this lead
     */
    public function revenues(): HasMany
    {
        return $this->hasMany(Revenue::class);
    }

    /**
     * Get the user who blocked this lead
     */
    public function blockedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'blocked_by');
    }

    /**
     * Get the user who reported this lead
     */
    public function reportedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    /**
     * Get the marketing team this lead belongs to
     */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'team_id');
    }

    /**
     * Get the product this lead is interested in
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    /**
     * Scope: Get overdue leads (no contact within SLA)
     */
    public function scopeOverdue($query, $hours = 48)
    {
        return $query->where('lead_status_id', 1) // 1 = New
            ->where('created_at', '<', now()->subHours($hours))
            ->whereDoesntHave('followUps');
    }

    /**
     * Scope: Get unattended leads (no assignment)
     */
    public function scopeUnattended($query)
    {
        return $query->whereNull('assigned_to');
    }

    /**
     * Scope: Filter by stage
     */
    public function scopeByStatus($query, $statusId)
    {
        return $query->where('lead_status_id', $statusId);
    }

    /**
     * Scope: Filter by source
     */
    public function scopeBySource($query, $source)
    {
        return $query->where('source_platform', $source);
    }

    /**
     * Scope: Filter by assigned user
     */
    public function scopeAssignedTo($query, $userId)
    {
        return $query->where('assigned_to', $userId);
    }

    /**
     * Check if lead is overdue based on SLA
     */
    public function isOverdue($slaHours = 48): bool
    {
        if ($this->lead_status_id !== 1) { // 1 = New
            return false;
        }

        return $this->created_at->diffInHours(now()) > $slaHours
            && $this->followUps()->count() === 0;
    }

    /**
     * Get days since lead creation
     */
    public function getDaysSinceCreationAttribute(): int
    {
        return $this->created_at->diffInDays(now());
    }

    /**
     * Get last follow-up record
     */
    public function getLastFollowUpAttribute()
    {
        return $this->followUps()->latest()->first();
    }

    /**
     * Get SLA violations for this lead
     */
    public function violations(): HasMany
    {
        return $this->hasMany(SlaViolation::class);
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class, 'campaign_id');
    }

    /**
     * Get SLA configuration via campaign
     */
    public function getSlaConfiguration(): ?SlaConfiguration
    {
        return $this->campaign?->slaConfiguration;
    }

    /**
     * Get time of first contact (first follow-up)
     */
    public function getFirstContactTime(): ?\Carbon\Carbon
    {
        $firstFollowUp = $this->followUps()->oldest()->first();
        return $firstFollowUp?->created_at;
    }

    /**
     * Get hours since lead creation
     */
    public function getTimeSinceCreation(): int
    {
        return $this->created_at->diffInHours(now());
    }

    /**
     * Get hours since last follow-up
     */
    public function getTimeSinceLastFollowUp(): ?int
    {
        $lastFollowUp = $this->followUps()->latest()->first();
        return $lastFollowUp?->created_at->diffInHours(now());
    }

    /**
     * Check comprehensive SLA compliance
     */
    public function checkSlaCompliance(): array
    {
        $sla = $this->getSlaConfiguration();

        if (!$sla) {
            return [
                'has_sla' => false,
                'compliant' => true,
                'violations' => [],
            ];
        }

        $violations = [];

        // Check first contact
        if ($sla->isFirstContactOverdue($this)) {
            $violations[] = [
                'type' => 'first_contact',
                'expected' => $sla->getFirstContactDeadline($this),
                'delay_hours' => $this->getTimeSinceCreation() - $sla->first_contact_hours,
            ];
        }

        // Check follow-up
        if ($sla->isFollowUpOverdue($this)) {
            $violations[] = [
                'type' => 'follow_up',
                'expected' => $sla->getFollowUpDeadline($this),
                'delay_hours' => $this->getTimeSinceLastFollowUp() - $sla->follow_up_hours,
            ];
        }

        // Check escalation
        if ($sla->shouldEscalate($this)) {
            $violations[] = [
                'type' => 'escalation',
                'expected' => $this->created_at->addHours($sla->escalation_after_hours),
                'delay_hours' => $this->getTimeSinceCreation() - $sla->escalation_after_hours,
            ];
        }

        return [
            'has_sla' => true,
            'compliant' => empty($violations),
            'violations' => $violations,
            'sla_config' => $sla,
        ];
    }

    /**
     * Get SLA status for display
     */
    public function getSlaStatusAttribute(): string
    {
        $compliance = $this->checkSlaCompliance();

        if (!$compliance['has_sla']) {
            return 'no_sla';
        }

        if ($compliance['compliant']) {
            return 'compliant';
        }

        return 'violated';
    }

}

