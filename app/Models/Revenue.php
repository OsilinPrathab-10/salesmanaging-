<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Revenue extends Model
{
    use HasFactory;

    protected $fillable = [
        'lead_id',
        'product_id',
        'submitted_by',
        'approved_by',
        'proposed_amount',
        'final_amount',
        'status',
        'remarks',
        'period',
        'month',
        'year',
        'approved_at',
    ];

    protected $casts = [
        'proposed_amount' => 'decimal:2',
        'final_amount' => 'decimal:2',
        'month' => 'integer',
        'year' => 'integer',
        'approved_at' => 'datetime',
    ];

    /**
     * Get the lead associated with the revenue.
     */
    public function lead()
    {
        return $this->belongsTo(Lead::class);
    }

    /**
     * Get the product associated with the revenue.
     */
    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Get the user who submitted the revenue.
     */
    public function submittedBy()
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    /**
     * Get the user who approved/rejected the revenue.
     */
    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * Scope a query to only include pending revenues.
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    /**
     * Scope a query to only include approved revenues.
     */
    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }
}
