<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PolicyPage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PolicyPageController extends Controller
{
    /**
     * Display a listing of policy pages
     */
    public function index()
    {
        $pages = PolicyPage::with('updatedBy')->orderBy('id')->get();
        return view('admin.policy-pages.index', compact('pages'));
    }

    /**
     * Show the form for editing the specified policy page
     */
    public function edit($slug)
    {
        $page = PolicyPage::where('slug', $slug)->firstOrFail();
        return view('admin.policy-pages.edit', compact('page'));
    }

    /**
     * Update the specified policy page
     */
    public function update(Request $request, $slug)
    {
        $page = PolicyPage::where('slug', $slug)->firstOrFail();

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'meta_description' => 'nullable|string|max:500',
            'is_active' => 'boolean',
        ]);

        $validated['last_updated_by'] = Auth::id();
        $validated['is_active'] = $request->has('is_active');

        $page->update($validated);

        return redirect()
            ->route('admin.policy-pages.index')
            ->with('success', 'Policy page updated successfully!');
    }

    /**
     * Preview the policy page
     */
    public function preview($slug)
    {
        $page = PolicyPage::where('slug', $slug)->firstOrFail();
        return view('policy-page', compact('page'));
    }
}
