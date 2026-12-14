<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\AppSetting;
use Illuminate\Support\Facades\Storage;

class AppSettingsController extends Controller
{
    /**
     * Show the app settings form.
     */
    public function index()
    {
        $settings = AppSetting::getSettings();
        return view('admin.app-settings.index', compact('settings'));
    }

    /**
     * Update the app settings.
     */
    public function update(\Illuminate\Http\Request $request)
    {
        $settings = AppSetting::getSettings();

        $validated = $request->validate([
            'app_name' => 'required|string|max:255',
            'primary_color' => 'required|string|size:7',
            'secondary_color' => 'required|string|size:7',
            'accent_color' => 'required|string|size:7',
            'background_color' => 'required|string|size:7',
            'surface_color' => 'required|string|size:7',
            'text_primary_color' => 'required|string|size:7',
            'text_secondary_color' => 'required|string|size:7',
            'success_color' => 'required|string|size:7',
            'warning_color' => 'required|string|size:7',
            'error_color' => 'required|string|size:7',
            'info_color' => 'required|string|size:7',
            'font_family' => 'required|string|max:255',
            'dark_mode_enabled' => 'nullable|boolean',
            'logo' => 'nullable|image|mimes:png,jpg,jpeg|max:2048',
            'icon' => 'nullable|image|mimes:png|max:1024',
            'favicon' => 'nullable|image|mimes:png,ico,svg,jpg,jpeg|max:512',
            'splash_screen' => 'nullable|image|mimes:png,jpg,jpeg|max:3072',
            // Platform icons
            'facebook_icon' => 'nullable|file|mimes:svg|max:512',
            'google_icon' => 'nullable|file|mimes:svg|max:512',
            'instagram_icon' => 'nullable|file|mimes:svg|max:512',
            'whatsapp_icon' => 'nullable|file|mimes:svg|max:512',
            'website_icon' => 'nullable|file|mimes:svg|max:512',
            'referral_icon' => 'nullable|file|mimes:svg|max:512',
            'other_icon' => 'nullable|file|mimes:svg|max:512',
            'default_whatsapp_message' => 'nullable|string',
            'followup_grace_period' => 'required|integer|min:0',
        ]);

        $data = $validated;
        unset($data['logo'], $data['icon'], $data['favicon'], $data['splash_screen'], $data['facebook_icon'], $data['google_icon'], $data['instagram_icon'], $data['whatsapp_icon'], $data['website_icon'], $data['referral_icon'], $data['other_icon']);
        $data['dark_mode_enabled'] = $request->has('dark_mode_enabled');

        // Handle file uploads
        if ($request->hasFile('logo')) {
            if ($settings->logo_path)
                \Illuminate\Support\Facades\Storage::disk('public')->delete($settings->logo_path);
            $data['logo_path'] = $request->file('logo')->store('app_branding', 'public');
        }

        if ($request->hasFile('icon')) {
            if ($settings->icon_path)
                \Illuminate\Support\Facades\Storage::disk('public')->delete($settings->icon_path);
            $data['icon_path'] = $request->file('icon')->store('app_branding', 'public');
        }

        if ($request->hasFile('favicon')) {
            if ($settings->favicon_path)
                \Illuminate\Support\Facades\Storage::disk('public')->delete($settings->favicon_path);
            $data['favicon_path'] = $request->file('favicon')->store('app_branding', 'public');
        }

        if ($request->hasFile('splash_screen')) {
            if ($settings->splash_screen_path)
                \Illuminate\Support\Facades\Storage::disk('public')->delete($settings->splash_screen_path);
            $data['splash_screen_path'] = $request->file('splash_screen')->store('app_branding', 'public');
        }

        // Handle platform icon uploads
        $platformIcons = ['facebook', 'google', 'instagram', 'whatsapp', 'website', 'referral', 'other'];
        foreach ($platformIcons as $platform) {
            $fieldName = $platform . '_icon';
            $pathField = $platform . '_icon_path';

            if ($request->hasFile($fieldName)) {
                if ($settings->$pathField)
                    \Illuminate\Support\Facades\Storage::disk('public')->delete($settings->$pathField);
                $data[$pathField] = $request->file($fieldName)->store('platform_icons', 'public');
            }
        }

        $settings->update($data);

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Settings updated successfully',
            ]);
        }

        return redirect()->back()->with('success', 'Settings updated successfully');
    }
}
