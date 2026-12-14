<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Scopes\TeamAccessScope;

class Campaign extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'campaign_id',
        'product_id',
        'platform',
        'facebook_page_id',
        'facebook_form_id',
        'google_form_id',
        'status',
        'budget',
        'start_date',
        'end_date',
        'total_leads',
        'total_conversions',
        'team_id',
    ];

    protected $casts = [
        'budget' => 'decimal:2',
        'start_date' => 'date',
        'end_date' => 'date',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get all leads for this campaign
     */
    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class, 'campaign_id');
    }

    /**
     * Get SLA configuration for this campaign
     */
    public function slaConfiguration(): HasOne
    {
        return $this->hasOne(SlaConfiguration::class);
    }

    /**
     * Get the product associated with this campaign
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Get the team associated with this campaign
     */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /**
     * Calculate ROI for this campaign
     */
    public function calculateROI(): float
    {
        if (!$this->budget || $this->budget == 0) {
            return 0;
        }

        $convertedStatusId = LeadStatus::where('slug', 'converted')->value('id');
        $conversions = $this->leads()->where('lead_status_id', $convertedStatusId)->count();
        $averageValue = 1000; // This should come from settings or conversion value

        $revenue = $conversions * $averageValue;
        $roi = (($revenue - $this->budget) / $this->budget) * 100;

        return round($roi, 2);
    }

    /**
     * Get conversion rate
     */
    public function getConversionRateAttribute(): float
    {
        $totalLeads = $this->leads_count ?? $this->leads()->count();

        if ($totalLeads <= 0) {
            return 0;
        }

        // Get count of actually converted leads from relationship
        $convertedStatusId = LeadStatus::where('slug', 'converted')->value('id');
        $conversions = $this->leads()->where('lead_status_id', $convertedStatusId)->count();

        return round(($conversions / $totalLeads) * 100, 2);
    }

    /**
     * Get cost per lead
     */
    public function getCostPerLeadAttribute(): float
    {
        $totalLeads = $this->leads_count ?? $this->leads()->count();

        if (!$this->budget || $totalLeads == 0) {
            return 0;
        }

        return round($this->budget / $totalLeads, 2);
    }

    /**
     * Scope: Active campaigns
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * Get form field mappings for this campaign (if Meta)
     */
    public function metaFormMappings(): HasMany
    {
        return $this->hasMany(MetaFormMapping::class, 'form_id', 'facebook_form_id');
    }

    /**
     * Check if this is a Meta campaign
     */
    public function isMetaCampaign(): bool
    {
        return in_array($this->platform, ['facebook', 'instagram']);
    }

    /**
     * The "booted" method of the model.
     */
    protected static function booted(): void
    {
        static::addGlobalScope(new TeamAccessScope);
    }
}
