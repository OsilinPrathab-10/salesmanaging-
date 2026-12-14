<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Language;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class LanguageController extends Controller
{
    /**
     * Display a listing of languages with AJAX support
     */
    public function index(Request $request)
    {
        // Check if this is an AJAX request (multiple methods for compatibility)
        if ($request->ajax() || $request->wantsJson() || $request->expectsJson()) {
            $query = Language::query();

            // Search
            if ($request->filled('search')) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%");
                });
            }

            // Filter by status
            if ($request->filled('status')) {
                $query->where('is_active', $request->status == 'active' ? 1 : 0);
            }

            $languages = $query->orderBy('display_order')->paginate(15);

            return response()->json([
                'success' => true,
                'data' => $languages->items(),
                'pagination' => [
                    'current_page' => $languages->currentPage(),
                    'last_page' => $languages->lastPage(),
                    'per_page' => $languages->perPage(),
                    'total' => $languages->total(),
                ]
            ]);
        }

        return view('admin.languages.index');
    }

    /**
     * Store a newly created language
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'code' => ['required', 'string', 'max:10', 'unique:languages,code', 'regex:/^[a-zA-Z]{2}(-[a-zA-Z]{2})?$/'],
            'display_order' => 'nullable|integer',
            'is_active' => 'nullable|boolean',
        ], [
            'code.regex' => 'The code must be in ISO format (e.g. en, fr, en-US).',
        ]);

        $validated['is_active'] = $request->has('is_active') ? true : false;
        $validated['display_order'] = $validated['display_order'] ?? 0;

        $language = Language::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Language created successfully',
            'data' => $language
        ]);
    }

    /**
     * Display the specified language
     */
    public function show($id)
    {
        $language = Language::findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $language
        ]);
    }

    /**
     * Update the specified language
     */
    public function update(Request $request, $id)
    {
        $language = Language::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'code' => ['required', 'string', 'max:10', 'unique:languages,code,' . $id, 'regex:/^[a-zA-Z]{2}(-[a-zA-Z]{2})?$/'],
            'display_order' => 'nullable|integer',
            'is_active' => 'nullable|boolean',
        ], [
            'code.regex' => 'The code must be in ISO format (e.g. en, fr, en-US).',
        ]);

        $validated['is_active'] = $request->has('is_active') ? true : false;
        $validated['display_order'] = $validated['display_order'] ?? 0;

        $language->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Language updated successfully',
            'data' => $language
        ]);
    }

    /**
     * Remove the specified language
     */
    public function destroy($id)
    {
        $language = Language::findOrFail($id);
        $language->delete();

        return response()->json([
            'success' => true,
            'message' => 'Language deleted successfully'
        ]);
    }

    /**
     * Toggle language active status
     */
    public function toggleStatus($id)
    {
        $language = Language::findOrFail($id);
        $language->is_active = !$language->is_active;
        $language->save();

        return response()->json([
            'success' => true,
            'message' => 'Language status updated successfully',
            'data' => $language
        ]);
    }
}
