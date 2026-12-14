<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Customer extends Model
{
    use HasFactory;

    protected $fillable = [
        'lead_id',
        'product_id',
        'name',
        'phone',
        'email',
        'city',
        'city_id',
        'state',
        'state_id',
        'country',
        'assigned_to',
        'total_amount',
        'paid_amount',
        'next_followup_date',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'total_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'next_followup_date' => 'date',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the lead that this customer originated from.
     */
    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    /**
     * Get the product this customer is interested in.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Get the user assigned to this customer.
     */
    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /**
     * Get the conversions associated with the customer.
     */
    public function conversions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Conversion::class);
    }

    /**
     * Get all reminders for this customer.
     */
    public function reminders(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(CustomerReminder::class);
    }

    /**
     * Get the latest active reminder.
     */
    public function latestReminder(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(CustomerReminder::class)->where('is_active', true)->latestOfMany('reminder_date');
    }
}
