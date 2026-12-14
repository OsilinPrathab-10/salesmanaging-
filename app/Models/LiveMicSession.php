<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LiveMicSession extends Model
{
    protected $fillable = [
        'session_id',
        'user_id',
        'started_by',
        'status',
        'started_at',
        'stopped_at',
        'chunk_count',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'stopped_at' => 'datetime',
    ];

    /** The sales user who is streaming. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** The admin who started the session. */
    public function startedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'started_by');
    }

    /** Scope: only active sessions. */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /** Increment chunk counter atomically. */
    public function incrementChunks(): void
    {
        $this->increment('chunk_count');
    }

    /** Stop this session. */
    public function stop(): void
    {
        $this->update([
            'status'     => 'stopped',
            'stopped_at' => now(),
        ]);
    }
}
