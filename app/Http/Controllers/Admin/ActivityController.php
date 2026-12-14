<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Carbon\Carbon;

class ActivityController extends Controller
{
    /**
     * Display activities and audit logs
     */
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = AuditLog::with(['user']);

            // Apply filters
            if ($request->filled('user_id')) {
                $query->where('user_id', $request->user_id);
            }

            if ($request->filled('action')) {
                $query->where('action', $request->action);
            }

            if ($request->filled('model_type')) {
                $query->where('model_type', 'like', '%' . $request->model_type . '%');
            }

            if ($request->filled('date_from')) {
                $query->where('created_at', '>=', Carbon::parse($request->date_from));
            }

            if ($request->filled('date_to')) {
                $query->where('created_at', '<=', Carbon::parse($request->date_to)->endOfDay());
            }

            if ($request->filled('search')) {
                $search = $request->search;
                $query->where(function($q) use ($search) {
                    $q->where('description', 'like', "%{$search}%")
                      ->orWhere('ip_address', 'like', "%{$search}%");
                });
            }

            $activities = $query->latest()->paginate($request->get('per_page', 25));

            return response()->json([
                'success' => true,
                'data' => $activities->map(function ($activity) {
                    return [
                        'id' => $activity->id,
                        'user' => $activity->user?->name ?? 'System',
                        'user_id' => $activity->user_id,
                        'action' => $activity->action,
                        'model_type' => $this->getModelName($activity->model_type),
                        'model_id' => $activity->model_id,
                        'description' => $activity->description,
                        'ip_address' => $activity->ip_address,
                        'user_agent' => $activity->user_agent,
                        'changes' => $activity->changes,
                        'created_at' => $activity->created_at->format('Y-m-d H:i:s'),
                        'time_ago' => $activity->created_at->diffForHumans(),
                    ];
                }),
                'pagination' => [
                    'total' => $activities->total(),
                    'per_page' => $activities->perPage(),
                    'current_page' => $activities->currentPage(),
                    'last_page' => $activities->lastPage(),
                ]
            ]);
        }

        $users = User::where('is_active', true)->get(['id', 'name']);
        
        return view('admin.activities.index', compact('users'));
    }

    /**
     * Get activity details
     */
    public function show($id)
    {
        $activity = AuditLog::with(['user'])->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $activity->id,
                'user' => $activity->user?->name ?? 'System',
                'action' => $activity->action,
                'model_type' => $this->getModelName($activity->model_type),
                'model_id' => $activity->model_id,
                'description' => $activity->description,
                'ip_address' => $activity->ip_address,
                'user_agent' => $activity->user_agent,
                'changes' => $activity->changes,
                'created_at' => $activity->created_at->format('Y-m-d H:i:s'),
            ]
        ]);
    }

    /**
     * Get activity statistics
     */
    public function stats(Request $request)
    {
        $dateFrom = $request->get('date_from', now()->subDays(30));
        $dateTo = $request->get('date_to', now());

        $stats = [
            'total_activities' => AuditLog::whereBetween('created_at', [$dateFrom, $dateTo])->count(),
            'unique_users' => AuditLog::whereBetween('created_at', [$dateFrom, $dateTo])->distinct('user_id')->count('user_id'),
            'actions_breakdown' => AuditLog::whereBetween('created_at', [$dateFrom, $dateTo])
                ->selectRaw('action, COUNT(*) as count')
                ->groupBy('action')
                ->get(),
            'top_users' => AuditLog::whereBetween('created_at', [$dateFrom, $dateTo])
                ->selectRaw('user_id, COUNT(*) as count')
                ->groupBy('user_id')
                ->orderByDesc('count')
                ->limit(10)
                ->with('user')
                ->get()
                ->map(function($item) {
                    return [
                        'user' => $item->user?->name ?? 'Unknown',
                        'count' => $item->count
                    ];
                }),
        ];

        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }

    /**
     * Get readable model name
     */
    private function getModelName($modelType)
    {
        if (!$modelType) {
            return 'N/A';
        }

        $parts = explode('\\', $modelType);
        return end($parts);
    }
}
