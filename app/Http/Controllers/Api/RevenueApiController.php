<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\Product;
use App\Models\Revenue;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class RevenueApiController extends Controller
{
    /**
     * Get revenue summary grouped by product for the authenticated user.
     */
    public function index(Request $request)
    {
        try {
            $user = Auth::user();

            // Get all products with their total revenue and converted customer count for this user
            $revenueSummary = Product::active()
                ->leftJoin('revenues', function ($join) use ($user) {
                    $join->on('products.id', '=', 'revenues.product_id')
                        ->where('revenues.submitted_by', '=', $user->id);
                })
                ->leftJoin('customers', function ($join) use ($user) {
                    $join->on('products.id', '=', 'customers.product_id')
                        ->where('customers.assigned_to', '=', $user->id);
                })
                ->select(
                    'products.id',
                    'products.name',
                    'products.is_c2c',
                    \DB::raw('COALESCE(SUM(DISTINCT revenues.final_amount), 0) as total_revenue_wrong_sum'),
                    \DB::raw('COUNT(DISTINCT customers.id) as converted_customers_count')
                )
                ->groupBy('products.id', 'products.name', 'products.is_c2c')
                ->orderBy('products.display_order')
                ->get();

            // Recalculate sums properly to avoid join duplicates if any
            $revenueSummary->each(function ($item) use ($user) {
                // Sum final_amount for approved records
                $item->total_revenue = Revenue::where('submitted_by', $user->id)
                    ->where('product_id', $item->id)
                    ->approved()
                    ->sum('final_amount');
                unset($item->total_revenue_wrong_sum);
            });

            return response()->json([
                'success' => true,
                'data' => $revenueSummary,
                'total_all_products' => $revenueSummary->sum('total_revenue')
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error fetching revenue summary: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get list of customers (leads) who have revenue records for a specific product.
     */
    public function getProductCustomers(Request $request, $productId)
    {
        // Merge route parameter into request for easy validation
        $request->merge(['product_id' => $productId]);

        $validator = Validator::make($request->all(), [
            'product_id' => 'required|exists:products,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Product ID is required',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $user = Auth::user();
            $productId = $request->product_id;
            $product = Product::find($productId);

            if (!$product) {
                return response()->json(['success' => false, 'message' => 'Product not found'], 404);
            }

            // Identify C2C product
            $isC2C = (bool) $product->is_c2c;
            $currentYear = date('Y');
            $currentMonth = date('n');

            // Get customers from the customers table for this user and product
            $customers = \App\Models\Customer::where('assigned_to', $user->id)
                ->where('product_id', $productId)
                ->get()
                ->map(function ($customer) use ($productId, $user, $isC2C, $currentYear, $currentMonth) {
                    // Get the specific revenue for this product/user combination via the lead_id
                    $revenueBaseQuery = Revenue::where('lead_id', $customer->lead_id)
                        ->where('product_id', $productId)
                        ->where('submitted_by', $user->id);

                    // Sum final_amount for approved records
                    $totalRevenue = (clone $revenueBaseQuery)->approved()->sum('final_amount');

                    // Check if revenue recorded for CURRENT period
                    $periodRecordQuery = (clone $revenueBaseQuery)->where('year', $currentYear);
                    if ($isC2C) {
                        $periodRecordQuery->where('month', $currentMonth);
                    }
                    $isRecorded = $periodRecordQuery->exists();

                    return [
                        'id' => $customer->id,
                        'lead_id' => $customer->lead_id,
                        'full_name' => $customer->name,
                        'phone' => $customer->phone,
                        'email' => $customer->email,
                        'total_revenue' => $totalRevenue,
                        'is_revenue_recorded' => $isRecorded, // True if recorded for this year (or month for C2C)
                        'created_at' => $customer->created_at->format('Y-m-d')
                    ];
                });

            return response()->json([
                'success' => true,
                'product_name' => $product->name,
                'data' => $customers,
                'total_customers' => $customers->count()
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error fetching product customers: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update revenue for a lead and product.
     * Logic:
     * - Card2Cash: Updates revenue for a specific month/year.
     * - Other Products: Updates a single lifetime revenue.
     */
    public function updateRevenue(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'lead_id' => 'required|exists:leads,id',
            'product_id' => 'required|exists:products,id',
            'amount' => 'required|numeric|min:0',
            'month' => 'nullable|integer|between:1,12',
            'year' => 'nullable|integer|min:2000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        $user = Auth::user();
        $lead = Lead::findOrFail($request->lead_id);
        $product = Product::findOrFail($request->product_id);

        $isAdmin = $user->hasRole('Admin');
        if (!$isAdmin && $lead->assigned_to !== $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. You can only update revenue for leads assigned to you.'
            ], 403);
        }

        // Identify C2C product from flag
        $isC2C = (bool) $product->is_c2c;

        $year = $request->input('year', date('Y'));
        $month = $isC2C ? $request->input('month', date('n')) : null;
        $period = $isC2C ? 'monthly' : 'yearly';

        if ($isC2C) {
            if (!$request->has('month') && !$request->has('year')) {
                // If neither provided, use current. If one provided, use it.
                // Already handled by defaults above.
            }
        }

        try {
            $revenue = Revenue::updateOrCreate(
                [
                    'lead_id' => $lead->id,
                    'product_id' => $product->id,
                    'month' => $month,
                    'year' => $year,
                ],
                [
                    'submitted_by' => $user->id,
                    'proposed_amount' => $request->amount,
                    'period' => $period,
                    'status' => 'pending', // Re-submit for approval if updated
                ]
            );

            return response()->json([
                'success' => true,
                'message' => $isC2C ? 'Monthly revenue updated successfully' : 'Yearly revenue updated successfully',
                'data' => $revenue,
                'was_updated' => !$revenue->wasRecentlyCreated // True if it was an update, False if new create
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update revenue: ' . $e->getMessage()
            ], 500);
        }
    }
}
