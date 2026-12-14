<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

class TeamAccessScope implements Scope
{
    /**
     * Apply the scope to a given Eloquent query builder.
     */
    public function apply(Builder $builder, Model $model): void
    {
        // Don't apply in console (artisan commands, jobs) or if not authenticated
        if (app()->runningInConsole() || !Auth::check()) {
            return;
        }

        $user = Auth::user();

        // Managers, Admins, and Super Admins get full access
        if ($user->hasRole(['Manager', 'Admin', 'Super Admin'])) {
            return;
        }

        // Apply restrictions for Digital Marketing role
        if ($user->hasRole('Digital Marketing')) {
            // Load the team if not already loaded to check if it's internal
            $team = $user->team;

            // If user has no team or the team is internal, they get full access
            if (!$team || $team->is_internal) {
                return;
            }

            // User belongs to an outsourced team, restrict access
            if ($model instanceof \App\Models\Campaign) {
                $builder->where('campaigns.team_id', $user->team_id);
            } elseif ($model instanceof \App\Models\Lead) {
                $builder->where('leads.team_id', $user->team_id);
            }
        }
    }
}
