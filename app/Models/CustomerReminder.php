<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class CustomerReminder extends Model
{
    use HasFactory;

    protected $fillable = [
        'customer_id',
        'user_id',
        'reminder_date',
        'amount',
        'notes',
        'is_active',
        'whatsapp_sent_at',
    ];

    protected $casts = [
        'reminder_date'   => 'date',
        'amount'          => 'decimal:2',
        'is_active'       => 'boolean',
        'whatsapp_sent_at'=> 'datetime',
        'created_at'      => 'datetime',
        'updated_at'      => 'datetime',
    ];

    // ── Relations ─────────────────────────────────────────────────────────────

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // ── Scopes ────────────────────────────────────────────────────────────────

    /** Only active (not dismissed) reminders */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /** Reminders due on a specific date (default: today) */
    public function scopeDueOn($query, $date = null)
    {
        $date ??= Carbon::today();
        return $query->whereDate('reminder_date', $date);
    }

    /** Reminders due today or in the past that haven't sent WhatsApp yet */
    public function scopePendingWhatsApp($query)
    {
        return $query
            ->active()
            ->whereDate('reminder_date', '<=', Carbon::today())
            ->whereNull('whatsapp_sent_at');
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    /** True if the reminder is due today or overdue */
    public function isDue(): bool
    {
        return $this->reminder_date->lte(Carbon::today());
    }

    /** Days until or since reminder date (negative = overdue) */
    public function daysUntil(): int
    {
        return (int) Carbon::today()->diffInDays($this->reminder_date, false);
    }
}
