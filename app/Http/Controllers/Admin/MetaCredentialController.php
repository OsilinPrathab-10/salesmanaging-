<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MetaCredential;
use Illuminate\Http\Request;

class MetaCredentialController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $credentials = MetaCredential::latest()->get();

            return response()->json([
                'success' => true,
                'data' => $credentials
            ]);
        }

        return view('admin.meta-credentials.index');
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return response()->json([
            'html' => view('admin.meta-credentials.partials.create-edit-modal')->render()
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'app_id' => 'required|string|max:255',
            'app_secret' => 'required|string|max:255',
            'page_access_token' => 'required|string',
            'verify_token' => 'nullable|string|max:255',
            'page_id' => 'required|string|max:255',
            'page_name' => 'nullable|string|max:255',
            'is_active' => 'boolean',
        ]);

        $credential = MetaCredential::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Meta Credential added successfully!',
            'data' => $credential
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        $credential = MetaCredential::findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $credential,
            'html' => view('admin.meta-credentials.partials.create-edit-modal', compact('credential'))->render()
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $credential = MetaCredential::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'app_id' => 'required|string|max:255',
            'app_secret' => 'nullable|string|max:255', // Nullable on update to keep existing
            'page_access_token' => 'nullable|string', // Nullable on update to keep existing
            'page_id' => 'required|string|max:255',
            'page_name' => 'nullable|string|max:255',
            'verify_token' => 'nullable|string|max:255',
            'is_active' => 'boolean',
        ]);

        // Don't overwrite secrets if they are empty in the request
        if (empty($validated['app_secret'])) {
            unset($validated['app_secret']);
        }
        if (empty($validated['page_access_token'])) {
            unset($validated['page_access_token']);
        }

        $credential->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Meta Credential updated successfully!',
            'data' => $credential
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $credential = MetaCredential::findOrFail($id);
        $credential->delete();

        return response()->json([
            'success' => true,
            'message' => 'Meta Credential deleted successfully!'
        ]);
    }

    /**
     * Toggle active status.
     */
    public function toggleStatus($id)
    {
        $credential = MetaCredential::findOrFail($id);

        // If activating, deactivate others? Usually only one Meta app is active at a time for webhooks? 
        // For now, let's allow multiple or assume the user manages it manually. 
        // Or if we want strict single active:
        // if (!$credential->is_active) {
        //     MetaCredential::where('id', '!=', $id)->update(['is_active' => false]);
        // }

        $credential->is_active = !$credential->is_active;
        $credential->save();

        return response()->json([
            'success' => true,
            'message' => 'Status updated successfully!',
            'is_active' => $credential->is_active
        ]);
    }
}
