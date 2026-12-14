<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\CustomerReminder;
use App\Http\Resources\CustomerResource;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class CustomerApiController extends Controller
{
    // ══════════════════════════════════════════════════════════════════════════
    // CUSTOMER LISTING
    // ══════════════════════════════════════════════════════════════════════════

    /**
     * GET /customers
     * List customers assigned to the authenticated sales user.
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $user  = $request->user();
            $query = Customer::with(['lead', 'assignedUser', 'product', 'latestReminder'])
                ->where('assigned_to', $user->id);

            if ($request->filled('search')) {
                $s = $request->search;
                $query->where(function ($q) use ($s) {
                    $q->where('name', 'LIKE', "%{$s}%")
                      ->orWhere('phone', 'LIKE', "%{$s}%");
                });
            }

            $customers = $query->latest()->paginate($request->input('per_page', 25));

            return response()->json([
                'success' => true,
                'data'    => CustomerResource::collection($customers),
                'meta'    => [
                    'current_page' => $customers->currentPage(),
                    'last_page'    => $customers->lastPage(),
                    'per_page'     => $customers->perPage(),
                    'total'        => $customers->total(),
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    // ══════════════════════════════════════════════════════════════════════════
    // SUMMARIES
    // ══════════════════════════════════════════════════════════════════════════

    /** GET /customers/product-summary */
    public function productSummary(): JsonResponse
    {
        try {
            $summary = Customer::leftJoin('products', 'customers.product_id', '=', 'products.id')
                ->select(
                    DB::raw('COALESCE(customers.product_id, 0) as product_id'),
                    DB::raw('COALESCE(products.name, "Other") as product_name'),
                    DB::raw('count(*) as customer_count')
                )
                ->groupBy('product_id', 'product_name')
                ->orderBy('customer_count', 'desc')
                ->get();

            return response()->json(['success' => true, 'data' => $summary]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    /** GET /customers/by-product?product_id=X */
    public function byProduct(Request $request): JsonResponse
    {
        try {
            $user      = $request->user();
            $productId = $request->query('product_id');

            if ($productId === null) {
                return response()->json(['success' => false, 'message' => 'Product ID is required'], 400);
            }

            $query = Customer::join('leads', 'customers.lead_id', '=', 'leads.id')
                ->with(['lead', 'assignedUser', 'product', 'latestReminder'])
                ->where('customers.assigned_to', $user->id)
                ->where('leads.is_blocked', false)
                ->where('leads.is_reported', false)
                ->select('customers.*');

            $filter = $request->query('filter');
            if ($filter && in_array($filter, ['today', 'month', 'last_month', 'quarter'])) {
                $range = $this->getDateRange($filter);
                $query->whereBetween('customers.created_at', [$range['from'], $range['to']]);
            }

            if ((int) $productId === 0) {
                $query->whereNull('customers.product_id');
                $productName = 'Other';
            } else {
                $query->where('customers.product_id', $productId);
                $product     = \App\Models\Product::find($productId);
                $productName = $product ? $product->name : 'Unknown';
            }

            $customers = $query->get();

            return response()->json([
                'success' => true,
                'data'    => CustomerResource::collection($customers),
                'meta'    => [
                    'product_id'   => (int) $productId,
                    'product_name' => $productName,
                    'total'        => $customers->count(),
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    // ══════════════════════════════════════════════════════════════════════════
    // CUSTOMER REMINDERS
    // ══════════════════════════════════════════════════════════════════════════

    /**
     * GET /customers/{customerId}/reminders
     * List all reminders for a specific customer (must be assigned to the caller).
     */
    public function listReminders(Request $request, int $customerId): JsonResponse
    {
        try {
            $customer = Customer::where('id', $customerId)
                ->where('assigned_to', $request->user()->id)
                ->firstOrFail();

            $reminders = CustomerReminder::where('customer_id', $customer->id)
                ->orderBy('reminder_date', 'asc')
                ->get()
                ->map(fn($r) => $this->formatReminder($r));

            return response()->json([
                'success' => true,
                'data'    => $reminders,
                'meta'    => ['total' => $reminders->count()],
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException) {
            return response()->json(['success' => false, 'message' => 'Customer not found or not assigned to you'], 404);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    /**
     * POST /customers/{customerId}/reminders
     * Create a new reminder.
     *
     * Body: reminder_date (Y-m-d, required), amount (optional), notes (optional)
     */
    public function storeReminder(Request $request, int $customerId): JsonResponse
    {
        try {
            $user     = $request->user();
            $customer = Customer::where('id', $customerId)
                ->where('assigned_to', $user->id)
                ->firstOrFail();

            $validated = $request->validate([
                'reminder_date' => 'required|date_format:Y-m-d',
                'amount'        => 'nullable|numeric|min:0',
                'notes'         => 'nullable|string|max:500',
            ]);

            $reminder = CustomerReminder::create([
                'customer_id'   => $customer->id,
                'user_id'       => $user->id,
                'reminder_date' => $validated['reminder_date'],
                'amount'        => $validated['amount'] ?? null,
                'notes'         => $validated['notes'] ?? null,
                'is_active'     => true,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Reminder created successfully',
                'data'    => $this->formatReminder($reminder->fresh()),
            ], 201);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException) {
            return response()->json(['success' => false, 'message' => 'Customer not found or not assigned to you'], 404);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['success' => false, 'message' => 'Validation error', 'errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    /**
     * POST /api/customers/update-payment
     * Input: customer_id, amount, notes, next_followup_date
     */
    public function updatePayment(Request $request): JsonResponse
    {
        try {
            $user = $request->user();
            
            $validated = $request->validate([
                'customer_id'        => 'required|exists:customers,id',
                'amount'             => 'required|numeric|min:0',
                'notes'              => 'nullable|string|max:500',
                'next_followup_date' => 'required|date_format:Y-m-d',
            ]);

            $customer = Customer::where('id', $validated['customer_id'])
                ->where('assigned_to', $user->id)
                ->firstOrFail();

            // 1. Update customer fields
            $customer->next_followup_date = $validated['next_followup_date'];
            $customer->save();

            // 3. Create a reminder record so the existing WhatsApp logic picks it up
            CustomerReminder::create([
                'customer_id'   => $customer->id,
                'user_id'       => $user->id,
                'reminder_date' => $customer->next_followup_date,
                'amount'        => $validated['amount'], // Store the amount in the reminder record
                'notes'         => $validated['notes'] ?? 'Follow-up after payment',
                'is_active'     => true,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Payment updated successfully',
                'data'    => new CustomerResource($customer->fresh()),
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException) {
            return response()->json(['success' => false, 'message' => 'Customer not found or not assigned to you'], 404);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['success' => false, 'message' => 'Validation error', 'errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }


    /**
     * PUT /customers/{customerId}/reminders/{reminderId}
     * Update reminder_date, amount, or notes.
     * Changing the date resets whatsapp_sent_at so the notification fires again.
     */
    public function updateReminder(Request $request, int $customerId, int $reminderId): JsonResponse
    {
        try {
            $user     = $request->user();
            $customer = Customer::where('id', $customerId)
                ->where('assigned_to', $user->id)
                ->firstOrFail();

            $reminder = CustomerReminder::where('id', $reminderId)
                ->where('customer_id', $customer->id)
                ->firstOrFail();

            $validated = $request->validate([
                'reminder_date' => 'sometimes|date_format:Y-m-d',
                'amount'        => 'nullable|numeric|min:0',
                'notes'         => 'nullable|string|max:500',
                'is_active'     => 'sometimes|boolean',
            ]);

            // Reset sent-at timestamp so WhatsApp triggers again on new date
            if (
                isset($validated['reminder_date']) &&
                $reminder->reminder_date->format('Y-m-d') !== $validated['reminder_date']
            ) {
                $validated['whatsapp_sent_at'] = null;
            }

            $reminder->update($validated);

            return response()->json([
                'success' => true,
                'message' => 'Reminder updated successfully',
                'data'    => $this->formatReminder($reminder->fresh()),
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException) {
            return response()->json(['success' => false, 'message' => 'Not found or access denied'], 404);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['success' => false, 'message' => 'Validation error', 'errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    /**
     * DELETE /customers/{customerId}/reminders/{reminderId}
     * Dismiss (soft-deactivate) a reminder.
     */
    public function deleteReminder(Request $request, int $customerId, int $reminderId): JsonResponse
    {
        try {
            $user     = $request->user();
            $customer = Customer::where('id', $customerId)
                ->where('assigned_to', $user->id)
                ->firstOrFail();

            $reminder = CustomerReminder::where('id', $reminderId)
                ->where('customer_id', $customer->id)
                ->firstOrFail();

            $reminder->update(['is_active' => false]);

            return response()->json(['success' => true, 'message' => 'Reminder dismissed']);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException) {
            return response()->json(['success' => false, 'message' => 'Not found or access denied'], 404);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    /**
     * GET /customers/reminders/upcoming
     * Dashboard widget: all upcoming + overdue active reminders for the logged-in user.
     */
    public function upcomingReminders(Request $request): JsonResponse
    {
        try {
            $user = $request->user();

            $reminders = CustomerReminder::with(['customer.product'])
                ->where('user_id', $user->id)
                ->active()
                ->orderBy('reminder_date', 'asc')
                ->get()
                ->map(function ($r) {
                    $data             = $this->formatReminder($r);
                    $data['customer'] = [
                        'id'      => $r->customer->id ?? null,
                        'name'    => $r->customer->name ?? null,
                        'phone'   => $r->customer->phone ?? null,
                        'product' => $r->customer->product->name ?? null,
                    ];
                    return $data;
                });

            return response()->json([
                'success' => true,
                'data'    => $reminders,
                'meta'    => ['total' => $reminders->count()],
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    /**
     * GET /api/customers/reminders/all
     * List ALL reminders for the authenticated user (active or inactive).
     */
    public function allReminders(Request $request): JsonResponse
    {
        try {
            $user = $request->user();

            $reminders = CustomerReminder::with(['customer.product'])
                ->where('user_id', $user->id)
                ->orderBy('reminder_date', 'desc')
                ->get()
                ->map(function ($r) {
                    $data             = $this->formatReminder($r);
                    $data['customer'] = [
                        'id'      => $r->customer->id ?? null,
                        'name'    => $r->customer->name ?? null,
                        'phone'   => $r->customer->phone ?? null,
                        'product' => $r->customer->product->name ?? null,
                    ];
                    return $data;
                });

            return response()->json([
                'success' => true,
                'data'    => $reminders,
                'meta'    => ['total' => $reminders->count()],
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    // ══════════════════════════════════════════════════════════════════════════
    // PRIVATE HELPERS
    // ══════════════════════════════════════════════════════════════════════════

    private function formatReminder(CustomerReminder $r): array
    {
        return [
            'id'               => $r->id,
            'customer_id'      => $r->customer_id,
            'reminder_date'    => $r->reminder_date?->format('Y-m-d'),
            'amount'           => $r->amount !== null ? (float) $r->amount : null,
            'notes'            => $r->notes,
            'is_active'        => $r->is_active,
            'is_due'           => $r->isDue(),
            'days_until'       => $r->daysUntil(),
            'whatsapp_sent_at' => $r->whatsapp_sent_at?->format('Y-m-d H:i'),
            'created_at'       => $r->created_at?->format('Y-m-d H:i'),
            'updated_at'       => $r->updated_at?->format('Y-m-d H:i'),
        ];
    }

    private function getDateRange(string $filter): array
    {
        $to = now();
        switch ($filter) {
            case 'today':      $from = now()->startOfDay(); break;
            case 'month':      $from = now()->startOfMonth(); break;
            case 'last_month':
                $from = now()->subMonth()->startOfMonth();
                $to   = now()->subMonth()->endOfMonth();
                break;
            case 'quarter':    $from = now()->startOfQuarter(); break;
            default:           $from = now()->startOfDay(); break;
        }
        return ['from' => $from, 'to' => $to];
    }
}
