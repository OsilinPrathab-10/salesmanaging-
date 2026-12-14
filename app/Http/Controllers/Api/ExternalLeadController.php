<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLeadRequest;
use App\Models\Lead;
use App\Services\LeadAssignmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ExternalLeadController extends Controller
{
    public function __construct(private LeadAssignmentService $leadAssignmentService)
    {
    }

    /**
     * Store a newly created lead from external HTML form submission.
     *
     * This endpoint is designed for external websites to submit leads directly.
     * Authentication is done via X-API-KEY header middleware.
     * Leads are automatically assigned based on multi-tier logic (product, language, round-robin).
     *
     * @param  \App\Http\Requests\StoreLeadRequest  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(StoreLeadRequest $request): JsonResponse
    {
        try {
            // Get the default lead status ID (typically 1 for 'New')
            $defaultLeadStatusId = 1;

            // Determine IP address (payload IP takes precedence over request client IP)
            $ipAddress = $request->validated('ip') ?: $request->ip();

            // Fetch IP geolocation data
            $geo = $this->getLocationFromIp($ipAddress);

            // Construct location string if not explicitly passed
            $location = $request->validated('location');
            if (empty($location)) {
                $locationParts = array_filter([$geo['city'], $geo['state'], $geo['country']]);
                if (!empty($locationParts)) {
                    $location = implode(', ', $locationParts);
                }
            }

            // Check if lead is from outsource (e.g. ?lead_source=outsource in URL/payload, or is_outsource=true)
            $leadSource = strtolower((string) ($request->validated('lead_source') ?? $request->input('lead_source') ?? $request->query('lead_source')));
            $isOutsource = ($leadSource === 'outsource')
                || filter_var($request->input('is_outsource'), FILTER_VALIDATE_BOOLEAN);

            // Prepare lead data
            $leadData = [
                'full_name'       => $request->validated('full_name'),
                'phone'           => $request->validated('phone'),
                'source_platform' => $request->validated('source_platform'),
                'lead_status_id'  => $defaultLeadStatusId,
                'description'     => $request->validated('description'),
                'ip_address'      => $ipAddress,
                'device_type'     => $request->validated('device_type') ?? $request->header('User-Agent', 'unknown'),
                'utm_source'      => $request->validated('utm_source'),
                'utm_medium'      => $request->validated('utm_medium'),
                'utm_campaign'    => $request->validated('utm_campaign'),
                'utm_content'     => $request->validated('utm_content'),
                'fbclid'          => $request->validated('fbclid'),
                'city'            => $geo['city'],
                'state'           => $geo['state'],
                'country'         => $geo['country'],
                'location'        => $location,
                'is_outsource'    => $isOutsource,
            ];

            if ($isOutsource) {
                $leadData['team_id'] = (int) $request->input('team_id', 1);
            } elseif ($request->filled('team_id')) {
                $leadData['team_id'] = (int) $request->validated('team_id');
            }

            // Add optional fields if provided
            if ($request->filled('email')) {
                $leadData['email'] = $request->validated('email');
            }

            if ($request->filled('campaign_name')) {
                $leadData['campaign_name'] = $request->validated('campaign_name');
            }

            // Log incoming payload lead data
            Log::info('External Lead Payload Received:', $leadData);

            // Check for existing lead by phone — serialised with a row-level lock so that
            // concurrent duplicate submissions (double-click, webhook retry, etc.) can never
            // both increment reentry_count or both create a new row.
            $phone = $request->validated('phone');

            $result = DB::transaction(function () use ($phone, $leadData, $request, $geo, $ipAddress, $location, $isOutsource) {

                // Lock this phone's row(s) for the duration of the transaction.
                // Any second concurrent request for the same phone will block here
                // until the first transaction commits.
                $existing = $phone
                    ? Lead::withTrashed()->where('phone', $phone)->lockForUpdate()->first()
                    : null;

                // ── Case 1: soft-deleted record — force delete then create fresh ──────
                if ($existing && $existing->trashed()) {
                    Log::info('External Lead: Soft-deleted lead found. Force-deleting to re-create.', [
                        'lead_id' => $existing->id, 'phone' => $phone,
                    ]);
                    $existing->forceDelete();
                    // Both operations happen inside the same transaction, so no gap
                    // exists for a race-condition duplicate insert.
                    $lead = Lead::create($leadData);
                    return ['action' => 'created', 'lead' => $lead];
                }

                // ── Case 2: non-trashed duplicate — re-entry (handled inside lock) ───
                if ($existing) {
                    Log::info('External Lead: Re-entry detected. Updating lead inside transaction.', [
                        'lead_id' => $existing->id, 'phone' => $phone,
                    ]);

                    $newStatusId = \App\Models\LeadStatus::where('slug', 'new')->value('id') ?? 1;

                    // Merge extra fields sent with this re-entry request
                    $extraData = array_filter([
                        'description'     => $request->validated('description') ?? $existing->description,
                        'campaign_name'   => $request->validated('campaign_name') ?? $existing->campaign_name,
                        'source_platform' => $request->validated('source_platform') ?? $existing->source_platform,
                        'location'        => $location ?? $existing->location,
                        'city'            => $geo['city'] ?? $existing->city,
                        'state'           => $geo['state'] ?? $existing->state,
                        'country'         => $geo['country'] ?? $existing->country,
                        'ip_address'      => $ipAddress ?? $existing->ip_address,
                        'utm_source'      => $request->validated('utm_source') ?? $existing->utm_source,
                        'utm_medium'      => $request->validated('utm_medium') ?? $existing->utm_medium,
                        'utm_campaign'    => $request->validated('utm_campaign') ?? $existing->utm_campaign,
                        'utm_content'     => $request->validated('utm_content') ?? $existing->utm_content,
                        'fbclid'          => $request->validated('fbclid') ?? $existing->fbclid,
                        'is_outsource'    => $isOutsource ? true : $existing->is_outsource,
                        'team_id'         => $isOutsource ? (int) $request->input('team_id', 1) : $existing->team_id,
                    ], fn($val) => !is_null($val));

                    $newReentryCount = ($existing->reentry_count ?? 0) + 1;

                    // Eloquent update for fillable fields
                    $existing->update(array_merge([
                        'lead_status_id' => $newStatusId,
                        'sub_status_id'  => null,
                        'reassigned_at'  => now(),
                        'reentry_count'  => $newReentryCount,
                    ], $extraData));

                    // created_at is NOT in $fillable — update it directly via query builder
                    // so the re-entry lead surfaces at the top of the admin index (ORDER BY created_at DESC)
                    DB::table('leads')->where('id', $existing->id)->update(['created_at' => now()]);

                    $existing->refresh();
                    return ['action' => 're-entry', 'lead' => $existing];
                }

                // ── Case 3: brand-new phone ───────────────────────────────────────────
                return ['action' => 'new', 'lead' => null];
            });

            // ── Post-transaction: handle re-entry notifications (outside lock) ─────
            if ($result['action'] === 're-entry') {
                $existing = $result['lead'];

                // Fire notifications & history outside the transaction to avoid
                // holding the DB lock while doing HTTP/push calls.
                $this->leadAssignmentService->recordReentryNotifications($existing);

                return response()->json([
                    'success' => true,
                    'message' => 'Returning lead re-assigned to the same sales executive',
                    'data' => [
                        'id'              => $existing->id,
                        'full_name'       => $existing->full_name,
                        'phone'           => $existing->phone,
                        'source_platform' => $existing->source_platform,
                        'assigned_to'     => $existing->assigned_to,
                        'reentry_count'   => $existing->reentry_count,
                        'is_outsource'    => (bool) $existing->is_outsource,
                        'team_id'         => $existing->team_id,
                    ],
                ], 200);
            }

            // ── Post-transaction: assign newly created lead ───────────────────────
            if ($result['action'] === 'created') {
                $lead = $result['lead'];
                $assignedUser = $this->leadAssignmentService->autoAssign($lead);
                $lead->refresh();

                return response()->json([
                    'success' => true,
                    'message' => 'Lead created and assigned successfully',
                    'data' => [
                        'id'               => $lead->id,
                        'full_name'        => $lead->full_name,
                        'phone'            => $lead->phone,
                        'source_platform'  => $lead->source_platform,
                        'assigned_to'      => $assignedUser?->id,
                        'assigned_to_name' => $assignedUser?->name,
                        'is_outsource'     => (bool) $lead->is_outsource,
                        'team_id'          => $lead->team_id,
                        'created_at'       => $lead->created_at->toIso8601String(),
                    ],
                ], 201);
            }

            // ── Brand-new phone: create lead ──────────────────────────────────────
            $lead = Lead::create($leadData);

            // Auto-assign lead using LeadAssignmentService
            $assignedUser = $this->leadAssignmentService->autoAssign($lead);

            // Refresh lead to get updated assignment data
            $lead->refresh();

            return response()->json([
                'success' => true,
                'message' => 'Lead created and assigned successfully',
                'data' => [
                    'id'               => $lead->id,
                    'full_name'        => $lead->full_name,
                    'phone'            => $lead->phone,
                    'source_platform'  => $lead->source_platform,
                    'assigned_to'      => $assignedUser?->id,
                    'assigned_to_name' => $assignedUser?->name,
                    'is_outsource'     => (bool) $lead->is_outsource,
                    'team_id'          => $lead->team_id,
                    'created_at'       => $lead->created_at->toIso8601String(),
                ],
            ], 201);
        } catch (\Exception $e) {
            Log::error('Error creating external lead from API:', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'request_data' => $request->except(['phone']), // Exclude sensitive data from logs
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to create lead. Please try again later.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Fetch IP geolocation details (city, state, country) using ip-api.com.
     *
     * @param  string|null  $ip
     * @return array{city: ?string, state: ?string, country: ?string}
     */
    private function getLocationFromIp(?string $ip): array
    {
        $result = [
            'city'    => null,
            'state'   => null,
            'country' => null,
        ];

        if (empty($ip) || $ip === '127.0.0.1' || $ip === '::1') {
            return $result;
        }

        try {
            $response = Http::timeout(3)->get("http://ip-api.com/json/{$ip}?fields=status,city,regionName,country");

            if ($response->successful() && $response->json('status') === 'success') {
                $result['city']    = $response->json('city');
                $result['state']   = $response->json('regionName');
                $result['country'] = $response->json('country');
            }
        } catch (\Exception $e) {
            Log::warning("IP Geolocation failed for IP {$ip}: " . $e->getMessage());
        }

        return $result;
    }
}
