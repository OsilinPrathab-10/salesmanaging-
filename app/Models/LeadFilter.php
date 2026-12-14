<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;

class LeadFilter extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'group_title',
        'description',
        'filter_conditions',
        'is_global',
        'created_by',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'filter_conditions' => 'array',
        'is_global' => 'boolean',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    /**
     * Get the user who created this filter
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Scope: Get only global filters
     */
    public function scopeGlobal(Builder $query): Builder
    {
        return $query->where('is_global', true);
    }

    /**
     * Scope: Get only personal filters
     */
    public function scopePersonal(Builder $query): Builder
    {
        return $query->where('is_global', false);
    }

    /**
     * Scope: Get only active filters
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope: Get filters available to a specific user
     * Returns global filters + user's personal filters
     */
    public function scopeAvailableFor(Builder $query, int $userId): Builder
    {
        return $query->where(function ($q) use ($userId) {
            $q->where('is_global', true)
                ->orWhere('created_by', $userId);
        });
    }

    /**
     * Get all filters available to a user (global + personal)
     */
    public static function getAvailableFilters(int $userId): \Illuminate\Database\Eloquent\Collection
    {
        return self::active()
            ->availableFor($userId)
            ->orderBy('is_global', 'desc')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    /**
     * Check if user can edit this filter
     */
    public function canEdit(int $userId, bool $isAdmin = false): bool
    {
        // Admins can edit global filters
        if ($this->is_global) {
            return $isAdmin;
        }

        // Users can only edit their own personal filters
        return $this->created_by === $userId;
    }

    /**
     * Check if user can delete this filter
     */
    public function canDelete(int $userId, bool $isAdmin = false): bool
    {
        return $this->canEdit($userId, $isAdmin);
    }

    /**
     * Get a summary of filter conditions for display
     */
    public function getConditionsSummary(): string
    {
        $conditions = $this->filter_conditions;
        $summary = [];

        if (isset($conditions['status']) && !empty($conditions['status'])) {
            $summary[] = 'Status: ' . count($conditions['status']) . ' selected';
        }

        if (isset($conditions['priority']) && !empty($conditions['priority'])) {
            $summary[] = 'Priority: ' . implode(', ', $conditions['priority']);
        }

        if (isset($conditions['source_platform']) && !empty($conditions['source_platform'])) {
            $summary[] = 'Source: ' . implode(', ', $conditions['source_platform']);
        }

        if (isset($conditions['campaign_id']) && !empty($conditions['campaign_id'])) {
            $summary[] = 'Campaigns: ' . count($conditions['campaign_id']) . ' selected';
        }

        if (isset($conditions['product_id']) && !empty($conditions['product_id'])) {
            $summary[] = 'Products: ' . count($conditions['product_id']) . ' selected';
        }

        if (isset($conditions['date_range'])) {
            $range = $conditions['date_range'];
            $summary[] = 'Date: ' . ($range['start'] ?? '') . ' to ' . ($range['end'] ?? '');
        }

        if (isset($conditions['assigned_to']) && !empty($conditions['assigned_to'])) {
            $summary[] = 'Assigned: ' . count($conditions['assigned_to']) . ' users';
        }

        if (isset($conditions['city']) && !empty($conditions['city'])) {
            $summary[] = 'Cities: ' . implode(', ', $conditions['city']);
        }

        if (isset($conditions['has_follow_up']) && $conditions['has_follow_up']) {
            $summary[] = 'Has follow-up';
        }

        if (isset($conditions['is_proper']) && $conditions['is_proper']) {
            $summary[] = 'Proper lead';
        }

        if (isset($conditions['is_overdue']) && $conditions['is_overdue']) {
            $summary[] = 'Overdue';
        }

        return !empty($summary) ? implode(' | ', $summary) : 'No conditions';
    }
}
