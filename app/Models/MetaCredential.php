<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;

class MetaCredential extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'app_id',
        'app_secret',
        'page_access_token',
        'verify_token',
        'page_id',
        'page_name',
        'is_active',
        'last_verified_at',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'last_verified_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Encrypt app_secret when setting
     */
    protected function appSecret(): Attribute
    {
        return Attribute::make(
            get: function ($value) {
                if (empty($value))
                    return $value;
                try {
                    return decrypt($value);
                } catch (\Illuminate\Contracts\Encryption\DecryptException $e) {
                    return $value;
                }
            },
            set: fn($value) => encrypt($value),
        );
    }

    /**
     * Encrypt page_access_token when setting
     */
    protected function pageAccessToken(): Attribute
    {
        return Attribute::make(
            get: function ($value) {
                if (empty($value))
                    return $value;
                try {
                    return decrypt($value);
                } catch (\Illuminate\Contracts\Encryption\DecryptException $e) {
                    return $value;
                }
            },
            set: fn($value) => encrypt($value),
        );
    }

    /**
     * Get the active credential
     */
    public static function getActive()
    {
        return self::where('is_active', true)->first();
    }

    /**
     * Check if credentials are configured
     */
    public static function isConfigured(): bool
    {
        return self::where('is_active', true)->exists();
    }
}
