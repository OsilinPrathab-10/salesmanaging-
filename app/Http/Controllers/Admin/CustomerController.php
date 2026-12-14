<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Product;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $query = Customer::with(['lead', 'product', 'assignedUser'])
            ->orderBy('created_at', 'desc');

        // Filters
        if ($request->has('product_id') && $request->product_id) {
            $query->where('product_id', $request->product_id);
        }

        if ($request->has('city') && $request->city) {
            $query->where('city', $request->city);
        }

        if ($request->has('state') && $request->state) {
            $query->where('state', $request->state);
        }

        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $customers = $query->paginate(15);

        if ($request->ajax()) {
            return response()->json([
                'html' => view('admin.customers.partials.table', compact('customers'))->render(),
                'pagination' => $customers->links()->toHtml()
            ]);
        }

        // Get filter options
        $products = Product::all();
        // efficient way to get unique cities/states from existing customers
        $cities = Customer::select('city')->distinct()->whereNotNull('city')->pluck('city');
        $states = Customer::select('state')->distinct()->whereNotNull('state')->pluck('state');

        return view('admin.customers.index', compact('customers', 'products', 'cities', 'states'));
    }

    public function show($id)
    {
        $customer = Customer::with(['lead', 'product', 'assignedUser'])->findOrFail($id);
        return response()->json([
            'html' => view('admin.customers.partials.details', compact('customer'))->render()
        ]);
    }
}
