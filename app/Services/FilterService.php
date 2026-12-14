<?php

namespace App\Services;

use App\Models\Lead;
use App\Models\LeadFilter;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Log;

class FilterService
{
    /**
     * Apply a saved filter to a Lead query
     */
    public function applyFilter(Builder $query, LeadFilter $filter, User $user): Builder
    {
        Log::info('Applying filter', [
            'filter_id' => $filter->id,
            'filter_name' => $filter->name,
            'user_id' => $user->id
        ]);

        return $this->applyConditions($query, $filter->filter_conditions, $user);
    }

    /**
     * Apply raw filter conditions to a Lead query
     */
    public function applyConditions(Builder $query, array $conditions, User $user): Builder
    {
        // Status filter
        if (isset($conditions['status']) && is_array($conditions['status']) && !empty($conditions['status'])) {
            $statuses = $conditions['status'];
            $query->where(function ($q) use ($statuses) {
                $q->whereIn('lead_status_id', $statuses)
                  ->orWhereIn('sub_status_id', $statuses);
            });
        }

        // Priority filter
        if (isset($conditions['priority']) && is_array($conditions['priority']) && !empty($conditions['priority'])) {
            $query->whereIn('priority', $conditions['priority']);
        }

        // Source platform filter
        if (isset($conditions['source_platform']) && is_array($conditions['source_platform']) && !empty($conditions['source_platform'])) {
            $query->whereIn('source_platform', $conditions['source_platform']);
        }

        // Campaign filter
        if (isset($conditions['campaign_id']) && is_array($conditions['campaign_id']) && !empty($conditions['campaign_id'])) {
            $query->whereIn('campaign_id', $conditions['campaign_id']);
        }

        // Product filter
        if (isset($conditions['product_id']) && is_array($conditions['product_id']) && !empty($conditions['product_id'])) {
            $productsSelected = $conditions['product_id'];
            $hasNullFilter = in_array('null', $productsSelected, true) || in_array(null, $productsSelected, true);
            $actualProductIds = array_filter($productsSelected, function ($val) {
                return $val !== 'null' && $val !== null && !empty($val);
            });

            if ($hasNullFilter && !empty($actualProductIds)) {
                $query->where(function ($q) use ($actualProductIds) {
                    $q->whereIn('product_id', $actualProductIds)
                        ->orWhereNull('product_id');
                });
            } elseif ($hasNullFilter) {
                $query->whereNull('product_id');
            } else {
                $query->whereIn('product_id', $actualProductIds);
            }
        }

        // Assigned to filter (admin only - regular users always see their own leads)
        if (isset($conditions['assigned_to']) && is_array($conditions['assigned_to']) && !empty($conditions['assigned_to'])) {
            // Only apply if user is admin, otherwise ignore this condition
            if ($user->hasRole('admin')) {
                $query->whereIn('assigned_to', $conditions['assigned_to']);
            }
        }

        // City filter
        if (isset($conditions['city']) && is_array($conditions['city']) && !empty($conditions['city'])) {
            $query->whereIn('city', $conditions['city']);
        }

        // State filter
        if (isset($conditions['state']) && is_array($conditions['state']) && !empty($conditions['state'])) {
            $query->whereIn('state', $conditions['state']);
        }

        // Country filter
        if (isset($conditions['country']) && is_array($conditions['country']) && !empty($conditions['country'])) {
            $query->whereIn('country', $conditions['country']);
        }

        // Date range filter
        if (isset($conditions['date_range']) && is_array($conditions['date_range'])) {
            $this->applyDateRange($query, $conditions['date_range']);
        }

        // Has follow-up filter
        if (!empty($conditions['has_follow_up'])) {
            $query->has('followUps');
        }

        // Is proper filter
        if (!empty($conditions['is_proper'])) {
            $query->where('is_proper', true);
        }

        // Is overdue filter (leads without follow-up in last 48 hours)
        if (!empty($conditions['is_overdue'])) {
            $query->overdue(48);
        }

        // Search filter (text search in name, phone, email)
        if (isset($conditions['search']) && !empty($conditions['search'])) {
            $searchTerm = $conditions['search'];
            $query->where(function ($q) use ($searchTerm) {
                $q->where('full_name', 'like', "%{$searchTerm}%")
                    ->orWhere('phone', 'like', "%{$searchTerm}%")
                    ->orWhere('email', 'like', "%{$searchTerm}%");
            });
        }

        return $query;
    }

    /**
     * Apply date range condition
     */
    protected function applyDateRange(Builder $query, array $dateRange): void
    {
        $field = $dateRange['field'] ?? 'created_at';
        $start = $dateRange['start'] ?? null;
        $end = $dateRange['end'] ?? null;

        // Validate field to prevent SQL injection
        $allowedFields = ['created_at', 'updated_at'];
        if (!in_array($field, $allowedFields)) {
            $field = 'created_at';
        }

        if ($start) {
            $query->whereDate($field, '>=', $start);
        }

        if ($end) {
            $query->whereDate($field, '<=', $end);
        }
    }

    /**
     * Validate filter conditions structure
     */
    public function validateConditions(array $conditions): array
    {
        $errors = [];

        // Validate status
        if (isset($conditions['status'])) {
            if (!is_array($conditions['status'])) {
                $errors[] = 'Status must be an array';
            }
        }

        // Validate priority
        if (isset($conditions['priority'])) {
            if (!is_array($conditions['priority'])) {
                $errors[] = 'Priority must be an array';
            } else {
                $validPriorities = ['low', 'medium', 'high'];
                foreach ($conditions['priority'] as $priority) {
                    if (!in_array($priority, $validPriorities)) {
                        $errors[] = "Invalid priority value: {$priority}";
                    }
                }
            }
        }

        // Validate source_platform
        if (isset($conditions['source_platform'])) {
            if (!is_array($conditions['source_platform'])) {
                $errors[] = 'Source platform must be an array';
            } else {
                $validPlatforms = ['facebook', 'google', 'instagram', 'website', 'referral', 'other'];
                foreach ($conditions['source_platform'] as $platform) {
                    if (!in_array($platform, $validPlatforms)) {
                        $errors[] = "Invalid source platform: {$platform}";
                    }
                }
            }
        }

        // Validate date_range
        if (isset($conditions['date_range'])) {
            if (!is_array($conditions['date_range'])) {
                $errors[] = 'Date range must be an array';
            } else {
                if (isset($conditions['date_range']['field'])) {
                    $allowedFields = ['created_at', 'updated_at'];
                    if (!in_array($conditions['date_range']['field'], $allowedFields)) {
                        $errors[] = 'Invalid date range field';
                    }
                }
            }
        }

        // Validate product_id
        if (isset($conditions['product_id'])) {
            if (!is_array($conditions['product_id'])) {
                $errors[] = 'Product ID must be an array';
            }
        }

        return $errors;
    }

    /**
     * Get count of leads matching filter conditions
     */
    public function getFilteredCount(array $conditions, User $user): int
    {
        $query = Lead::query();

        // For non-admin users, only count their assigned leads
        if (!$user->hasRole('admin')) {
            $query->where('assigned_to', $user->id);
        }

        $query = $this->applyConditions($query, $conditions, $user);

        return $query->count();
    }

    /**
     * Get available filter options for building filters
     */
    public function getFilterOptions(): array
    {
        return [
            'priorities' => ['low', 'medium', 'high'],
            'source_platforms' => ['facebook', 'google', 'instagram', 'website', 'referral', 'other'],
            'date_fields' => ['created_at', 'updated_at'],
            'products' => \App\Models\Product::active()->ordered()->get(['id', 'name']),
        ];
    }
}
