<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class SalesTarget extends Model
{
    use HasFactory;

    /**
     * Calculate and sync achieved statistics
     */
    public function syncAchievement(): void
    {
        $this->update([
            'achieved_leads' => $this->getAchievedLeadsCount(),
            'achieved_conversions' => $this->getAchievedConversionsCount(),
            'achieved_revenue' => $this->getAchievedRevenue(),
        ]);
    }

    /**
     * Get unique leads count (created + reassigned in period)
     */
    public function getAchievedLeadsCount(): int
    {
        $userIds = $this->target_type === 'team'
            ? $this->team->members->pluck('id')->toArray()
            : [$this->user_id];

        // Ensure dates are Carbon instances
        $startDate = Carbon::parse($this->start_date)->startOfDay();
        $endDate = Carbon::parse($this->end_date)->endOfDay();

        // 1. Leads reassigned to user(s) in range
        $assignedLeadIds = LeadAssignment::whereIn('assigned_to', $userIds)
            ->whereBetween('created_at', [$startDate, $endDate])
            ->pluck('lead_id')
            ->unique();

        // 2. Leads created by user(s) or for user(s) in range
        $createdLeadIds = Lead::whereIn('assigned_to', $userIds)
            ->whereBetween('created_at', [$startDate, $endDate])
            ->pluck('id');

        return Lead::whereIn('id', $assignedLeadIds->merge($createdLeadIds)->unique())->count();
    }

    /**
     * Get conversions count (leads with status 4)
     */
    public function getAchievedConversionsCount(): int
    {
        $userIds = $this->target_type === 'team'
            ? $this->team->members->pluck('id')->toArray()
            : [$this->user_id];

        // Ensure dates are Carbon instances
        $startDate = Carbon::parse($this->start_date)->startOfDay();
        $endDate = Carbon::parse($this->end_date)->endOfDay();

        return Lead::whereIn('assigned_to', $userIds)
            ->where('lead_status_id', 4) // Converted
            ->whereBetween('updated_at', [$startDate, $endDate])
            ->count();
    }

    /**
     * Get total revenue from revenues table
     */
    public function getAchievedRevenue(): float
    {
        $userIds = $this->target_type === 'team'
            ? $this->team->members->pluck('id')->toArray()
            : [$this->user_id];

        // Ensure dates are Carbon instances
        $startDate = Carbon::parse($this->start_date)->startOfDay();
        $endDate = Carbon::parse($this->end_date)->endOfDay();

        // Sum final_amount for approved revenues only
        return (float) Revenue::whereIn('submitted_by', $userIds)
            ->whereBetween('created_at', [$startDate, $endDate])
            ->where('status', 'approved')
            ->sum('final_amount');
    }

    protected $fillable = [
        'team_id',
        'user_id',
        'target_type',
        'period_type',
        'start_date',
        'end_date',
        'target_leads',
        'target_conversions',
        'target_revenue',
        'achieved_leads',
        'achieved_conversions',
        'achieved_revenue',
        'created_by',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'target_leads' => 'integer',
        'target_conversions' => 'integer',
        'target_revenue' => 'decimal:2',
        'achieved_leads' => 'integer',
        'achieved_conversions' => 'integer',
        'achieved_revenue' => 'decimal:2',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the team this target belongs to
     */
    public function team(): BelongsTo
    {
        return $this->belongsTo(SalesTeam::class, 'team_id');
    }

    /**
     * Get the user this target belongs to (for individual targets)
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get the user who created this target
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Scope: Active targets (current period)
     */
    public function scopeActive($query)
    {
        return $query->where('start_date', '<=', now())
            ->where('end_date', '>=', now());
    }

    /**
     * Scope: For specific period
     */
    public function scopeForPeriod($query, $startDate, $endDate)
    {
        return $query->where(function ($q) use ($startDate, $endDate) {
            $q->whereBetween('start_date', [$startDate, $endDate])
                ->orWhereBetween('end_date', [$startDate, $endDate])
                ->orWhere(function ($q2) use ($startDate, $endDate) {
                    $q2->where('start_date', '<=', $startDate)
                        ->where('end_date', '>=', $endDate);
                });
        });
    }

    /**
     * Scope: Team targets only
     */
    public function scopeTeamTargets($query)
    {
        return $query->where('target_type', 'team');
    }

    /**
     * Scope: Individual targets only
     */
    public function scopeIndividualTargets($query)
    {
        return $query->where('target_type', 'individual');
    }

    /**
     * Get achievement percentage for leads
     */
    public function getLeadsAchievementPercentageAttribute(): float
    {
        if ($this->target_leads == 0)
            return 0;
        return round(($this->achieved_leads / $this->target_leads) * 100, 2);
    }

    /**
     * Get achievement percentage for conversions
     */
    public function getConversionsAchievementPercentageAttribute(): float
    {
        if ($this->target_conversions == 0)
            return 0;
        return round(($this->achieved_conversions / $this->target_conversions) * 100, 2);
    }

    /**
     * Get achievement percentage for revenue
     */
    public function getRevenueAchievementPercentageAttribute(): float
    {
        if ($this->target_revenue == 0)
            return 0;
        return round(($this->achieved_revenue / $this->target_revenue) * 100, 2);
    }

    /**
     * Get overall achievement percentage (average of all metrics)
     */
    public function getOverallAchievementPercentageAttribute(): float
    {
        $percentages = [
            $this->leads_achievement_percentage,
            $this->conversions_achievement_percentage,
            $this->revenue_achievement_percentage,
        ];

        return round(array_sum($percentages) / count($percentages), 2);
    }

    /**
     * Check if target is achieved
     */
    public function isAchieved(): bool
    {
        return $this->achieved_leads >= $this->target_leads
            && $this->achieved_conversions >= $this->target_conversions
            && $this->achieved_revenue >= $this->target_revenue;
    }

    /**
     * Check if target is currently active
     */
    public function isActive(): bool
    {
        return $this->start_date <= now() && $this->end_date >= now();
    }
}
