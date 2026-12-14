<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CallDuration extends Model
{
    protected $fillable = [
        'lead_id',
        'user_id',
        'phone',
        'call_type',
        'duration',
        'status',
        'called_at',
        'called_end',
        'is_pushed',
        'push_attempts',
        'failure_reason',
    ];

    protected $casts = [
        'called_at' => 'datetime',
        'called_end' => 'datetime',
        'is_pushed' => 'boolean',
        'duration' => 'integer',
        'push_attempts' => 'integer',
    ];

    protected static function boot()
    {
        parent::boot();

        static::saving(function ($model) {
            // Only calculate duration if it's not already set
            if (is_null($model->duration) && $model->called_at && $model->called_end) {
                $start = \Illuminate\Support\Carbon::parse($model->called_at);
                $end = \Illuminate\Support\Carbon::parse($model->called_end);
                $model->duration = (int) $start->diffInSeconds($end);
            }
        });
    }

    public function lead()
    {
        return $this->belongsTo(Lead::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
