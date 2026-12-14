<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FollowUp extends Model
{
    use HasFactory;

    protected $fillable = [
        'lead_id',
        'user_id',
        'phone',
        'follow_up_type',
        'scheduled_at',
        'completed_at',
        'status',
        'notes',
        'outcome',
        'last_fcm_sent_at',
        'fcm_reminder_sent_at',
        'whatsapp_reminder_sent_at',
        'whatsapp_missed_alert_sent_at',
        'alarm_scheduled_on_device',
        'device_alarm_id',
        'admin_updated_at',
    ];

    protected $casts = [
        'scheduled_at' => 'datetime',
        'completed_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'last_fcm_sent_at' => 'datetime',
        'fcm_reminder_sent_at' => 'datetime',
        'whatsapp_reminder_sent_at' => 'datetime',
        'whatsapp_missed_alert_sent_at' => 'datetime',
        'alarm_scheduled_on_device' => 'boolean',
        'admin_updated_at' => 'datetime',
    ];

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scheduledAlarms()
    {
        return $this->hasMany(ScheduledAlarm::class);
    }
}
