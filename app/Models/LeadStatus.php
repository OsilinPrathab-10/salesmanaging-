<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LeadStatus extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'parent_id',
        'color',
        'description',
        'order',
        'is_active',
        'min_outgoing_calls',
        'show_followup_update_screen',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'order' => 'integer',
        'parent_id' => 'integer',
        'min_outgoing_calls' => 'integer',
        'show_followup_update_screen' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get parent status
     */
    public function parent(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(LeadStatus::class, 'parent_id');
    }

    /**
     * Get child statuses
     */
    public function children(): HasMany
    {
        return $this->hasMany(LeadStatus::class, 'parent_id')->ordered();
    }

    /**
     * Get all leads with this status
     */
    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class, 'lead_status_id');
    }

    /**
     * Get the per-stage SLA configuration for this status
     */
    public function stageSlaConfig(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(\App\Models\StageSlaConfig::class, 'lead_status_id');
    }

    /**
     * Scope: Get only parent statuses
     */
    public function scopeOnlyParents($query)
    {
        return $query->whereNull('parent_id');
    }

    /**
     * Scope: Get only child statuses
     */
    public function scopeOnlyChildren($query)
    {
        return $query->whereNotNull('parent_id');
    }

    /**
     * Scope: Get only active statuses
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope: Order by display order
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('order');
    }
}
