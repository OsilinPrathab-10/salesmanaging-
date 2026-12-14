<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Revenue;
use Illuminate\Support\Facades\Auth;

class RevenueController extends Controller
{
    /**
     * Display a listing of the revenues.
     */
    public function index(Request $request)
    {
        $query = Revenue::with(['lead', 'product', 'submittedBy', 'approvedBy'])
            ->orderBy('created_at', 'desc');

        // Initial filter state
        $status = $request->input('status', 'pending');

        if ($status && $status !== 'all') {
            $query->where('status', $status);
        }

        $revenues = $query->paginate(15);

        // Calculate totals for summary
        $pendingCount = Revenue::where('status', 'pending')->count();
        $approvedCount = Revenue::where('status', 'approved')->count();
        $totalApprovedAmount = Revenue::where('status', 'approved')->sum('final_amount');

        if ($request->ajax()) {
            return response()->json([
                'html' => view('admin.revenues.partials.table', compact('revenues'))->render(),
                'pagination' => $revenues->links()->toHtml()
            ]);
        }

        return view('admin.revenues.index', compact('revenues', 'status', 'pendingCount', 'approvedCount', 'totalApprovedAmount'));
    }

    /**
     * Approve the revenue.
     */
    public function approve(Request $request, $id)
    {
        $request->validate([
            'final_amount' => 'required|numeric|min:0',
        ]);

        $revenue = Revenue::findOrFail($id);

        $revenue->update([
            'status' => 'approved',
            'final_amount' => $request->final_amount,
            'approved_by' => Auth::id(),
            'approved_at' => now(),
            'remarks' => $request->remarks // Optional remarks explicitly for approval
        ]);

        return redirect()->back()->with('success', 'Revenue approved successfully.');
    }

    /**
     * Reject the revenue.
     */
    public function reject(Request $request, $id)
    {
        $request->validate([
            'remarks' => 'required|string|max:500',
        ]);

        $revenue = Revenue::findOrFail($id);

        $revenue->update([
            'status' => 'rejected',
            'approved_by' => Auth::id(),
            'approved_at' => now(),
            'remarks' => $request->remarks,
        ]);

        return redirect()->back()->with('success', 'Revenue rejected.');
    }
    /**
     * Update the revenue record.
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'final_amount' => 'required|numeric|min:0',
            'remarks' => 'nullable|string|max:500',
        ]);

        $revenue = Revenue::findOrFail($id);

        $revenue->update([
            'final_amount' => $request->final_amount,
            'remarks' => $request->remarks,
        ]);

        return redirect()->back()->with('success', 'Revenue record updated successfully.');
    }
}
