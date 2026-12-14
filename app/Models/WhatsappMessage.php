<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WhatsappMessage extends Model
{
    use HasFactory;

    protected $fillable = [
        'lead_id',
        'user_id',
        'message_type',
        'direction',
        'template_name',
        'variables',
        'message_content',
        'media_url',
        'whatsapp_message_id',
        'status',
        'delivery_status',
        'sent_at',
        'delivered_at',
        'read_at',
        'external_message_id',
        'error_message',
    ];

    protected $casts = [
        'variables' => 'array',
        'sent_at' => 'datetime',
        'delivered_at' => 'datetime',
        'read_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Scopes
    public function scopeDelivered($query)
    {
        return $query->where('delivery_status', 'delivered');
    }

    public function scopeFailed($query)
    {
        return $query->where('delivery_status', 'failed');
    }

    public function scopeSent($query)
    {
        return $query->where('delivery_status', 'sent');
    }

    public function scopeTemplate($query)
    {
        return $query->where('message_type', 'template');
    }

    public function scopeForLead($query, $leadId)
    {
        return $query->where('lead_id', $leadId);
    }
}
