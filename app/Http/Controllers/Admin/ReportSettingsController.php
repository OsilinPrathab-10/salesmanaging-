<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\AppSetting;
use App\Models\LeadStatus;

class ReportSettingsController extends Controller
{
    /**
     * Show the report settings form.
     */
    public function index()
    {
        $settings = AppSetting::getSettings();
        // Get all parent statuses with their children to choose from
        $statuses = LeadStatus::onlyParents()->active()->ordered()->with('children')->get();
        
        return view('admin.reports.settings', compact('settings', 'statuses'));
    }

    /**
     * Update the report settings.
     */
    public function update(Request $request)
    {
        $settings = AppSetting::getSettings();

        $validated = $request->validate([
            'eod_status_ids' => 'nullable|array',
            'eod_status_ids.*' => 'exists:lead_statuses,id',
        ]);

        $settings->update([
            'eod_report_status_ids' => $validated['eod_status_ids'] ?? [],
        ]);

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Report settings updated successfully',
            ]);
        }

        return redirect()->back()->with('success', 'Report settings updated successfully');
    }
}
