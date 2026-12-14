<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppSetting extends Model
{
    protected $fillable = [
        'app_name',
        'logo_path',
        'icon_path',
        'favicon_path',
        'splash_screen_path',
        'facebook_icon_path',
        'google_icon_path',
        'instagram_icon_path',
        'whatsapp_icon_path',
        'website_icon_path',
        'referral_icon_path',
        'other_icon_path',
        'primary_color',
        'secondary_color',
        'accent_color',
        'background_color',
        'surface_color',
        'text_primary_color',
        'text_secondary_color',
        'success_color',
        'warning_color',
        'error_color',
        'info_color',
        'font_family',
        'dark_mode_enabled',
        'default_whatsapp_message',
        'followup_grace_period',
        'eod_report_status_ids',
    ];

    protected $casts = [
        'dark_mode_enabled' => 'boolean',
        'eod_report_status_ids' => 'array',
    ];

    /**
     * Get the single settings record or create one with defaults.
     */
    public static function getSettings()
    {
        return self::firstOrCreate([], [
            'app_name' => config('app.name'),
            'primary_color' => '#3498db',
            'secondary_color' => '#2ecc71',
            'accent_color' => '#e74c3c',
            'followup_grace_period' => 10,
        ]);
    }

    /**
     * Get the full URL for the logo.
     */
    public function getLogoUrlAttribute(): ?string
    {
        return $this->logo_path ? \Storage::url($this->logo_path) : null;
    }

    /**
     * Get the full URL for the app icon.
     */
    public function getIconUrlAttribute(): ?string
    {
        return $this->icon_path ? \Storage::url($this->icon_path) : null;
    }

    /**
     * Get the full URL for the favicon.
     */
    public function getFaviconUrlAttribute(): ?string
    {
        return $this->favicon_path ? \Storage::url($this->favicon_path) : null;
    }

    /**
     * Get the full URL for the splash screen.
     */
    public function getSplashScreenUrlAttribute(): ?string
    {
        return $this->splash_screen_path ? \Storage::url($this->splash_screen_path) : null;
    }

    /**
     * Get the full URL for the Facebook icon.
     */
    public function getFacebookIconUrlAttribute(): ?string
    {
        return $this->facebook_icon_path ? \Storage::url($this->facebook_icon_path) : null;
    }

    /**
     * Get the full URL for the Google icon.
     */
    public function getGoogleIconUrlAttribute(): ?string
    {
        return $this->google_icon_path ? \Storage::url($this->google_icon_path) : null;
    }

    /**
     * Get the full URL for the Instagram icon.
     */
    public function getInstagramIconUrlAttribute(): ?string
    {
        return $this->instagram_icon_path ? \Storage::url($this->instagram_icon_path) : null;
    }

    /**
     * Get the full URL for the WhatsApp icon.
     */
    public function getWhatsappIconUrlAttribute(): ?string
    {
        return $this->whatsapp_icon_path ? \Storage::url($this->whatsapp_icon_path) : null;
    }

    /**
     * Get the full URL for the Website icon.
     */
    public function getWebsiteIconUrlAttribute(): ?string
    {
        return $this->website_icon_path ? \Storage::url($this->website_icon_path) : null;
    }

    /**
     * Get the full URL for the Referral icon.
     */
    public function getReferralIconUrlAttribute(): ?string
    {
        return $this->referral_icon_path ? \Storage::url($this->referral_icon_path) : null;
    }

    /**
     * Get the full URL for the Other icon.
     */
    public function getOtherIconUrlAttribute(): ?string
    {
        return $this->other_icon_path ? \Storage::url($this->other_icon_path) : null;
    }
}
