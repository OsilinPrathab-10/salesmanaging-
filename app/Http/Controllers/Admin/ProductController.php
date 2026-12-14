<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    /**
     * Display a listing of products with AJAX support
     */
    public function index(Request $request)
    {
        // Check if this is an AJAX request (multiple methods for compatibility)
        if ($request->ajax() || $request->wantsJson() || $request->expectsJson()) {
            $query = Product::query();

            // Search
            if ($request->filled('search')) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            }

            // Filter by status
            if ($request->filled('status')) {
                $query->where('is_active', $request->status == 'active' ? 1 : 0);
            }

            if ($request->has('all')) {
                $products = $query->orderBy('display_order')->get();
                return response()->json([
                    'success' => true,
                    'data' => $products
                ]);
            }

            $products = $query->orderBy('display_order')->paginate(15);

            return response()->json([
                'success' => true,
                'data' => $products->items(),
                'pagination' => [
                    'current_page' => $products->currentPage(),
                    'last_page' => $products->lastPage(),
                    'per_page' => $products->perPage(),
                    'total' => $products->total(),
                ]
            ]);
        }

        return view('admin.products.index');
    }

    /**
     * Store a newly created product
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'display_order' => 'nullable|integer',
            'is_active' => 'nullable|boolean',
            'is_c2c' => 'nullable|boolean',
        ]);

        $validated['is_active'] = $request->has('is_active') ? true : false;
        $validated['is_c2c'] = $request->has('is_c2c') ? true : false;
        $validated['display_order'] = $validated['display_order'] ?? 0;

        $product = Product::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Product created successfully',
            'data' => $product
        ]);
    }

    /**
     * Display the specified product
     */
    public function show($id)
    {
        $product = Product::with('documents')->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $product
        ]);
    }

    /**
     * Update the specified product
     */
    public function update(Request $request, $id)
    {
        $product = Product::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'display_order' => 'nullable|integer',
            'is_active' => 'nullable|boolean',
            'is_c2c' => 'nullable|boolean',
        ]);

        $validated['is_active'] = $request->has('is_active') ? true : false;
        $validated['is_c2c'] = $request->has('is_c2c') ? true : false;
        $validated['display_order'] = $validated['display_order'] ?? 0;

        $product->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Product updated successfully',
            'data' => $product->load('documents')
        ]);
    }

    /**
     * Remove the specified product
     */
    public function destroy($id)
    {
        $product = Product::findOrFail($id);

        // Delete associated files
        foreach ($product->documents as $document) {
            if ($document->file_path && \Illuminate\Support\Facades\Storage::exists($document->file_path)) {
                \Illuminate\Support\Facades\Storage::delete($document->file_path);
            }
        }

        $product->delete();

        return response()->json([
            'success' => true,
            'message' => 'Product deleted successfully'
        ]);
    }

    /**
     * Upload a document for a product
     */
    public function uploadDocument(Request $request, $productId)
    {
        $product = Product::findOrFail($productId);

        $request->validate([
            'file' => 'required|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:10240', // 10MB
            'title' => 'required|string|max:255',
        ]);

        $file = $request->file('file');
        $filename = time() . '_' . $file->getClientOriginalName();
        $path = $file->storeAs('product_documents/' . $product->id, $filename, 'public');

        $document = $product->documents()->create([
            'title' => $request->title,
            'file_name' => $file->getClientOriginalName(),
            'file_path' => $path,
            'file_size' => $file->getSize(),
            'mime_type' => $file->getMimeType(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Document uploaded successfully',
            'data' => $document
        ]);
    }

    /**
     * Delete a product document
     */
    public function deleteDocument($productId, $documentId)
    {
        $document = \App\Models\ProductDocument::where('product_id', $productId)
            ->where('id', $documentId)
            ->firstOrFail();

        $document->delete();

        return response()->json([
            'success' => true,
            'message' => 'Document deleted successfully'
        ]);
    }

    /**
     * Toggle product active status
     */
    public function toggleStatus($id)
    {
        $product = Product::findOrFail($id);
        $product->is_active = !$product->is_active;
        $product->save();

        return response()->json([
            'success' => true,
            'message' => 'Product status updated successfully',
            'data' => $product
        ]);
    }

    /**
     * View a product document inline
     */
    public function viewDocument($id)
    {
        $document = \App\Models\ProductDocument::findOrFail($id);

        // Handle path carefully - sometimes it might already have public/ prefix or not
        $path = storage_path('app/public/' . $document->file_path);

        if (!file_exists($path)) {
            // Try without public if not found
            $path = storage_path('app/' . $document->file_path);
        }

        if (!file_exists($path)) {
            abort(404, 'File not found at: ' . $path);
        }

        $headers = [
            'Content-Type' => $document->mime_type ?: 'application/octet-stream',
            'Content-Disposition' => 'inline; filename="' . $document->file_name . '"',
            'Cache-Control' => 'public, max-age=3600',
        ];

        return response()->file($path, $headers);
    }
}
