<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WhatsappAutomation extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'trigger_event',
        'template_name',
        'conditions',
        'is_active',
        'delay_minutes',
        'description',
        'image_path',
        'gallabox_media_handle',
    ];

    protected $casts = [
        'conditions' => 'array',
        'is_active' => 'boolean',
        'delay_minutes' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Scope to get only active automations
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to filter by trigger event
     */
    public function scopeForEvent($query, $event)
    {
        return $query->where('trigger_event', $event);
    }

    /**
     * Get active automations for a specific event
     */
    public static function getActiveForEvent($event)
    {
        return static::active()->forEvent($event)->get();
    }

    /**
     * Check if conditions match the given data
     * 
     * @param array $data Data to check against conditions
     * @return bool
     */
    public function matchesConditions($data)
    {
        // If no conditions, always match
        if (empty($this->conditions)) {
            return true;
        }

        // Check each condition
        foreach ($this->conditions as $key => $value) {
            // If condition value is an array, check if data value is in array
            if (is_array($value)) {
                if (!isset($data[$key]) || !in_array($data[$key], $value)) {
                    return false;
                }
            } else {
                // Direct comparison
                if (!isset($data[$key]) || $data[$key] != $value) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * Get the scheduled time for this automation
     * 
     * @param \DateTime|null $baseTime Base time to calculate from (default: now)
     * @return \DateTime
     */
    public function getScheduledTime($baseTime = null)
    {
        $baseTime = $baseTime ?? now();

        if ($this->delay_minutes == 0) {
            return $baseTime;
        }

        return $baseTime->copy()->addMinutes($this->delay_minutes);
    }
}
