<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScheduledAlarm extends Model
{
    use HasFactory;

    protected $fillable = [
        'follow_up_id',
        'user_id',
        'alarm_time',
        'early_alarm_time',
        'fcm_sent_at',
        'fcm_message_id',
        'delivery_status',
        'alarm_type',
        'snooze_count',
        'error_message',
    ];

    protected $casts = [
        'alarm_time' => 'datetime',
        'early_alarm_time' => 'datetime',
        'fcm_sent_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the follow-up that owns this alarm.
     */
    public function followUp(): BelongsTo
    {
        return $this->belongsTo(FollowUp::class);
    }

    /**
     * Get the user that owns this alarm.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope a query to only include pending alarms.
     */
    public function scopePending($query)
    {
        return $query->where('delivery_status', 'pending');
    }

    /**
     * Scope a query to only include failed alarms.
     */
    public function scopeFailed($query)
    {
        return $query->where('delivery_status', 'failed');
    }

    /**
     * Mark this alarm as sent.
     */
    public function markAsSent(string $messageId = null): void
    {
        $this->update([
            'delivery_status' => 'sent',
            'fcm_sent_at' => now(),
            'fcm_message_id' => $messageId,
        ]);
    }

    /**
     * Mark this alarm as delivered.
     */
    public function markAsDelivered(): void
    {
        $this->update(['delivery_status' => 'delivered']);
    }

    /**
     * Mark this alarm as failed.
     */
    public function markAsFailed(string $errorMessage = null): void
    {
        $this->update([
            'delivery_status' => 'failed',
            'error_message' => $errorMessage,
        ]);
    }

    /**
     * Increment snooze count.
     */
    public function incrementSnooze(): void
    {
        $this->increment('snooze_count');
    }
}
