<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class AppSettingsController extends Controller
{
    /**
     * Get the app appearance settings.
     */
    public function index()
    {
        $settings = \App\Models\AppSetting::getSettings();

        return response()->json([
            'success' => true,
            'data' => [
                'branding' => [
                    'app_name' => $settings->app_name,
                    'logo_url' => $settings->logo_url ? url($settings->logo_url) : null,
                    'icon_url' => $settings->icon_url ? url($settings->icon_url) : null,
                    'splash_screen_url' => $settings->splash_screen_url ? url($settings->splash_screen_url) : null,
                ],
                'colors' => [
                    'primary' => $settings->primary_color,
                    'secondary' => $settings->secondary_color,
                    'accent' => $settings->accent_color,
                    'background' => $settings->background_color,
                    'surface' => $settings->surface_color,
                    'text_primary' => $settings->text_primary_color,
                    'text_secondary' => $settings->text_secondary_color,
                    'success' => $settings->success_color,
                    'warning' => $settings->warning_color,
                    'error' => $settings->error_color,
                    'info' => $settings->info_color,
                ],
                'typography' => [
                    'font_family' => $settings->font_family,
                ],
                'features' => [
                    'dark_mode_enabled' => $settings->dark_mode_enabled,
                    'default_whatsapp_message' => $settings->default_whatsapp_message,
                ],
                'platform_icons' => [
                    'facebook' => $settings->facebook_icon_url ? url($settings->facebook_icon_url) : null,
                    'google' => $settings->google_icon_url ? url($settings->google_icon_url) : null,
                    'instagram' => $settings->instagram_icon_url ? url($settings->instagram_icon_url) : null,
                    'whatsapp' => $settings->whatsapp_icon_url ? url($settings->whatsapp_icon_url) : null,
                    'website' => $settings->website_icon_url ? url($settings->website_icon_url) : null,
                    'referral' => $settings->referral_icon_url ? url($settings->referral_icon_url) : null,
                    'other' => $settings->other_icon_url ? url($settings->other_icon_url) : null,
                ]
            ]
        ]);
    }

    /**
     * Update app settings.
     */
    public function update(Request $request)
    {
        $settings = \App\Models\AppSetting::getSettings();

        $validated = $request->validate([
            'app_name' => 'nullable|string|max:255',
            'primary_color' => 'nullable|string|max:7',
            'default_whatsapp_message' => 'nullable|string',
            // Add other fields as needed for future updates
        ]);

        $settings->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Settings updated successfully',
            'data' => [
                'default_whatsapp_message' => $settings->default_whatsapp_message,
            ]
        ]);
    }
}
