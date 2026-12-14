<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Collection;

class StageSlaConfig extends Model
{
    use HasFactory;

    protected $table = 'stage_sla_configs';

    protected $fillable = [
        'lead_status_id',
        'target_days',
        'alert_days',
        'is_active',
        'notify_manager',
        'notify_user_id',
    ];

    protected $casts = [
        'target_days'    => 'integer',
        'alert_days'     => 'integer',
        'is_active'      => 'boolean',
        'notify_manager' => 'boolean',
        'created_at'     => 'datetime',
        'updated_at'     => 'datetime',
    ];

    /**
     * The lead status / pipeline stage this SLA belongs to.
     */
    public function leadStatus(): BelongsTo
    {
        return $this->belongsTo(LeadStatus::class, 'lead_status_id');
    }

    /**
     * Optional specific user to notify.
     */
    public function notifyUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'notify_user_id');
    }

    // ──────────────────────────────────────────────────────────
    //  Helpers
    // ──────────────────────────────────────────────────────────

    /**
     * Get the active SLA config for a given status ID.
     */
    public static function getForStatus(int $statusId): ?self
    {
        return static::where('lead_status_id', $statusId)
                     ->where('is_active', true)
                     ->first();
    }

    /**
     * Check whether a given lead has exceeded this SLA.
     *
     * @param  Lead  $lead
     * @return bool
     */
    public function isOverdue(Lead $lead): bool
    {
        $entry = $lead->stage_entry_date ?? $lead->created_at;
        if (! $entry) {
            return false;
        }
        return $entry->diffInDays(now()) >= $this->alert_days;
    }

    /**
     * Return all active SLA configs keyed by lead_status_id.
     *
     * @return Collection<int, self>
     */
    public static function getAllActive(): Collection
    {
        return static::where('is_active', true)
                     ->with('leadStatus')
                     ->get()
                     ->keyBy('lead_status_id');
    }

    /**
     * Spec defaults — keyed by lead_status SLUG.
     * Used by seeder and "Reset to Defaults" action.
     *
     * [slug => [target_days, alert_days]]
     */
    public static function specDefaults(): array
    {
        return [
            'new-lead'       => ['target_days' => 1, 'alert_days' => 2],
            'contacted'      => ['target_days' => 2, 'alert_days' => 3],
            'followup-cold'  => ['target_days' => 5, 'alert_days' => 6],
            'followup-warm'  => ['target_days' => 3, 'alert_days' => 4],
            'followup-hot'   => ['target_days' => 1, 'alert_days' => 2],
            'interested'     => ['target_days' => 3, 'alert_days' => 4],
            'positive'       => ['target_days' => 2, 'alert_days' => 3],
        ];
    }
}
