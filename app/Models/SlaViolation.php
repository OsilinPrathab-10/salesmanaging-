<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SlaViolation extends Model
{
    use HasFactory;

    protected $fillable = [
        'lead_id',
        'sla_configuration_id',
        'violation_type',
        'expected_time',
        'actual_time',
        'delay_hours',
        'assigned_user_id',
        'escalated_to_user_id',
        'escalated_at',
        'resolved_at',
        'resolution_notes',
        'status',
    ];

    protected $casts = [
        'expected_time' => 'datetime',
        'actual_time' => 'datetime',
        'escalated_at' => 'datetime',
        'resolved_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the lead this violation belongs to
     */
    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    /**
     * Get the SLA configuration
     */
    public function slaConfiguration(): BelongsTo
    {
        return $this->belongsTo(SlaConfiguration::class);
    }

    /**
     * Get the user assigned when violation occurred
     */
    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    /**
     * Get the user escalated to
     */
    public function escalatedToUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'escalated_to_user_id');
    }

    /**
     * Scope: Open violations
     */
    public function scopeOpen($query)
    {
        return $query->where('status', 'open');
    }

    /**
     * Scope: Escalated violations
     */
    public function scopeEscalated($query)
    {
        return $query->where('status', 'escalated');
    }

    /**
     * Scope: Resolved violations
     */
    public function scopeResolved($query)
    {
        return $query->where('status', 'resolved');
    }

    /**
     * Scope: By violation type
     */
    public function scopeByType($query, $type)
    {
        return $query->where('violation_type', $type);
    }

    /**
     * Mark violation as escalated
     */
    public function escalate(User $escalateTo): void
    {
        $this->update([
            'status' => 'escalated',
            'escalated_to_user_id' => $escalateTo->id,
            'escalated_at' => now(),
        ]);
    }

    /**
     * Mark violation as resolved
     */
    public function resolve(string $notes = null): void
    {
        $this->update([
            'status' => 'resolved',
            'resolved_at' => now(),
            'resolution_notes' => $notes,
        ]);
    }

    /**
     * Check if violation is still open
     */
    public function isOpen(): bool
    {
        return $this->status === 'open';
    }

    /**
     * Get delay in human readable format
     */
    public function getDelayTextAttribute(): string
    {
        if ($this->delay_hours < 24) {
            return $this->delay_hours . ' hours';
        }
        
        $days = floor($this->delay_hours / 24);
        $hours = $this->delay_hours % 24;
        
        return $days . ' days' . ($hours > 0 ? ', ' . $hours . ' hours' : '');
    }
}
