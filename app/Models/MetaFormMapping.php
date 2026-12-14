<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MetaFormMapping extends Model
{
    use HasFactory;

    protected $fillable = [
        'form_id',
        'form_name',
        'meta_field_name',
        'lead_field_name',
        'transformation',
        'default_value',
        'is_required',
    ];

    protected $casts = [
        'is_required' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get mappings for a specific form
     */
    public static function getMappingsForForm(string $formId): array
    {
        return self::where('form_id', $formId)
            ->get()
            ->mapWithKeys(function ($mapping) {
                return [
                    $mapping->meta_field_name => [
                        'lead_field' => $mapping->lead_field_name,
                        'transformation' => $mapping->transformation,
                        'default_value' => $mapping->default_value,
                        'is_required' => $mapping->is_required,
                    ]
                ];
            })
            ->toArray();
    }

    /**
     * Apply transformation if specified
     */
    public function applyTransformation($value)
    {
        if (!$this->transformation || !$value) {
            return $value;
        }

        return match ($this->transformation) {
            'lowercase' => strtolower($value),
            'uppercase' => strtoupper($value),
            'trim' => trim($value),
            'phone_cleanup' => preg_replace('/[^0-9]/', '', $value),
            default => $value,
        };
    }
}
