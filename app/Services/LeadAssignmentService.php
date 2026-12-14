<?php

namespace App\Services;

use App\Models\Lead;
use App\Models\User;
use App\Models\Language;
use App\Models\LeadAssignment;
use App\Services\WhatsAppAutomationService;
use Illuminate\Support\Facades\Log;

class LeadAssignmentService
{
    protected $fcmService;
    protected $whatsappService;

    public function __construct(FcmService $fcmService, WhatsAppAutomationService $whatsappService)
    {
        $this->fcmService = $fcmService;
        $this->whatsappService = $whatsappService;
    }

    /**
     * Automatically assign a lead based on enhanced multi-tier logic:
     * 1. Primary language match + lowest lead count
     * 2. Secondary/other language match + lowest lead count
     * 3. All sales users + lowest lead count (for null language)
     *
     * @param Lead $lead
     * @return User|null
     */
    public function autoAssign(Lead $lead): ?User
    {
        try {
            // ─── Tier 0: Product-based assignment (Highest Priority) ─────────────
            $eligibleUsers = null;
            $matchTier = null;

            if ($lead->product_id) {
                $eligibleUsers = $this->findUsersByProduct($lead->product_id);
                if ($eligibleUsers->isNotEmpty()) {
                    $matchTier = 'product';
                    Log::info("Found users assigned to product", [
                        'product_id' => $lead->product_id,
                        'user_count' => $eligibleUsers->count()
                    ]);
                }
            }

            // ─── Tier 1-3: Language-based or fallback ─────────────────────────────
            if (!$eligibleUsers || $eligibleUsers->isEmpty()) {
                // 1. Determine Language ID if not set
                $languageId = $this->resolveLanguageId($lead);

                if ($languageId) {
                    // Tier 1: Primary language match
                    $eligibleUsers = $this->findUsersByPrimaryLanguage($languageId);

                    if ($eligibleUsers->isNotEmpty()) {
                        $matchTier = 'primary';
                        Log::info("Found users with primary language match", [
                            'language_id' => $languageId,
                            'user_count' => $eligibleUsers->count()
                        ]);
                    } else {
                        // Tier 2: Secondary/other language match
                        $eligibleUsers = $this->findUsersBySecondaryLanguage($languageId);

                        if ($eligibleUsers->isNotEmpty()) {
                            $matchTier = 'secondary';
                            Log::info("Found users with secondary/other language match", [
                                'language_id' => $languageId,
                                'user_count' => $eligibleUsers->count()
                            ]);
                        }
                    }
                }

                // Tier 3: All sales users (for null language or no language match)
                if (!$eligibleUsers || $eligibleUsers->isEmpty()) {
                    $eligibleUsers = $this->getAllSalesUsers();
                    $matchTier = isset($languageId) && $languageId ? 'no_match' : 'null_language';

                    if ($eligibleUsers->isNotEmpty()) {
                        Log::info("Using all sales users", [
                            'reason' => $matchTier,
                            'user_count' => $eligibleUsers->count()
                        ]);
                    }
                }
            }

            if ($eligibleUsers->isEmpty()) {
                Log::warning("Lead assignment skipped: No eligible sales users found", [
                    'lead_id' => $lead->id
                ]);
                return null;
            }

            // Select user with lowest lead count assigned TODAY
            // We prioritize balancing based on the specific product if available
            $assignedUser = $this->selectUserWithLowestLeadCount($eligibleUsers, today(), $lead->product_id);

            if (!$assignedUser) {
                Log::warning("Lead assignment skipped: Could not select user", [
                    'lead_id' => $lead->id
                ]);
                return null;
            }

            // Update Lead
            $lead->update([
                'assigned_to' => $assignedUser->id,
                'assigned_at' => $lead->assigned_at ?? now(),
                'reassigned_at' => now(),
            ]);

            // Create assignment record
            $reason = $this->getAssignmentReason($matchTier, $lead->product_id ?? null);
            LeadAssignment::create([
                'lead_id' => $lead->id,
                'assigned_from' => null,
                'assigned_to' => $assignedUser->id,
                'reason' => $reason,
                'assigned_by' => auth()->id() ?? 1,
            ]);

            Log::info("Lead auto-assigned successfully", [
                'lead_id' => $lead->id,
                'assigned_to' => $assignedUser->id,
                'assigned_to_name' => $assignedUser->name,
                'match_tier' => $matchTier,
                'product_id' => $lead->product_id,
                'todays_product_lead_count' => $this->countAssignedLeads($assignedUser->id, today(), $lead->product_id)
            ]);

            // Send Push Notification
            $this->fcmService->sendLeadAssignmentNotification($assignedUser->id, $lead);

            // Send WhatsApp Assignment Notification via Automation Service
            try {
                $whatsappResult = $this->whatsappService->sendLeadAssignedNotification($lead);

                if ($whatsappResult['success']) {
                    Log::info("WhatsApp automation triggered for lead assignment", [
                        'lead_id' => $lead->id,
                        'assigned_to' => $assignedUser->id
                    ]);
                } else {
                    Log::warning("WhatsApp automation failed for lead assignment", [
                        'lead_id' => $lead->id,
                        'assigned_to' => $assignedUser->id,
                        'reason' => $whatsappResult['message'] ?? 'Service disabled or no active automation'
                    ]);
                }
            } catch (\Exception $e) {
                Log::error("Exception triggering WhatsApp automation: " . $e->getMessage(), [
                    'lead_id' => $lead->id,
                    'assigned_to' => $assignedUser->id
                ]);
            }

            return $assignedUser;

        } catch (\Exception $e) {
            Log::error("Failed to auto-assign lead ID {$lead->id}: " . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            return null;
        }
    }

    /**
     * Handle a returning (duplicate) lead that has re-entered the CRM.
     *
     * - Checks if the previously assigned sales user is still active
     * - If active, keeps the same assigned sales user
     * - If inactive, auto-assigns the lead to a new active user
     * - Resets status to 'new' slug
     * - Updates reassigned_at timestamp
     * - Increments reentry_count
     * - Resets TFC (Time to First Call) by deleting previous call logs
     * - Creates an assignment history record
     * - Sends push & WhatsApp notifications to the assigned user
     *
     * @param  Lead        $lead        The existing lead record
     * @param  array       $newData     Optional fields to update (campaign_id, product_id, etc.)
     * @return Lead
     */
    public function handleReturningLead(Lead $lead, array $newData = []): Lead
    {
        $newStatusId = \App\Models\LeadStatus::where('slug', 'new')->value('id') ?? 1;
        $previousUserId = $lead->assigned_to;
        
        $previousUser = $previousUserId ? \App\Models\User::find($previousUserId) : null;
        $isActiveUser = $previousUser && $previousUser->is_active;

        $updatePayload = array_merge([
            'lead_status_id' => $newStatusId,
            'sub_status_id'  => null,
            'reassigned_at'  => now(),
            'reentry_count'  => ($lead->reentry_count ?? 0) + 1,
        ], $newData);
        
        if (!$isActiveUser) {
            $updatePayload['assigned_to'] = null;
        }

        $lead->update($updatePayload);
        
        // Reset TFC by deleting existing call logs for this lead
        $lead->callLogs()->delete();

        // created_at is NOT in $fillable — update it via raw query builder so the
        // re-entry lead surfaces at the top of the admin index (ORDER BY created_at DESC).
        \Illuminate\Support\Facades\DB::table('leads')
            ->where('id', $lead->id)
            ->update(['created_at' => now()]);

        $lead->refresh();

        if ($isActiveUser) {
            Log::info('Lead re-entry: returning lead updated', [
                'lead_id'       => $lead->id,
                'phone'         => $lead->phone,
                'assigned_to'   => $previousUserId,
                'reentry_count' => $lead->reentry_count,
            ]);

            // Notifications & history
            $this->recordReentryNotifications($lead);
        } else {
            Log::info('Lead re-entry: previous user inactive or null, triggering autoAssign', [
                'lead_id'       => $lead->id,
                'phone'         => $lead->phone,
                'previous_user' => $previousUserId,
            ]);
            
            $this->autoAssign($lead);
        }

        return $lead;
    }

    /**
     * Fire push + WhatsApp notifications and write the assignment history record
     * for a returning lead. Called after the DB transaction has committed so we
     * never hold a row-level lock during slow HTTP/push calls.
     *
     * @param  Lead  $lead  (already refreshed with the new reentry_count)
     */
    public function recordReentryNotifications(Lead $lead): void
    {
        $previousUserId = $lead->assigned_to;

        Log::info('Lead re-entry: firing notifications', [
            'lead_id'       => $lead->id,
            'phone'         => $lead->phone,
            'assigned_to'   => $previousUserId,
            'reentry_count' => $lead->reentry_count,
        ]);

        if ($previousUserId) {
            LeadAssignment::create([
                'lead_id'       => $lead->id,
                'assigned_from' => $previousUserId,
                'assigned_to'   => $previousUserId,
                'reason'        => 'Lead re-entry: returning lead re-assigned to same sales user (reentry #' . $lead->reentry_count . ')',
                'assigned_by'   => auth()->id() ?? 1,
            ]);

            // Send push notification
            $this->fcmService->sendLeadAssignmentNotification($previousUserId, $lead);

            // Send WhatsApp notification
            try {
                $this->whatsappService->sendLeadAssignedNotification($lead);
            } catch (\Exception $e) {
                Log::warning('WhatsApp notification failed on lead re-entry: ' . $e->getMessage(), [
                    'lead_id' => $lead->id,
                ]);
            }
        }
    }


    /**
     * Resolve language ID from lead
     */
    protected function resolveLanguageId(Lead $lead): ?int
    {
        if ($lead->language_id) {
            return $lead->language_id;
        }

        if ($lead->language) {
            $language = Language::where('name', 'like', "%{$lead->language}%")
                ->orWhere('code', strtolower($lead->language))
                ->first();

            if ($language) {
                $lead->update(['language_id' => $language->id]);
                return $language->id;
            }
        }

        return null;
    }

    /**
     * Find users assigned to a specific product
     */
    protected function findUsersByProduct($productId)
    {
        return User::role(['Sales Executive'])
            ->where('is_active', true)
            ->whereHas('products', function ($q) use ($productId) {
                $q->where('products.id', $productId);
            })
            ->orderBy('id')
            ->get();
    }

    /**
     * Find users with primary language match
     */
    protected function findUsersByPrimaryLanguage($languageId)
    {
        return User::role(['Sales Executive'])
            ->where('is_active', true)
            ->where('primary_language_id', $languageId)
            ->orderBy('id')
            ->get();
    }

    /**
     * Find users with secondary or other language match
     */
    protected function findUsersBySecondaryLanguage($languageId)
    {
        return User::role(['Sales Executive'])
            ->where('is_active', true)
            ->where(function ($query) use ($languageId) {
                $query->where('secondary_language_id', $languageId)
                    ->orWhere('other_language_id', $languageId);
            })
            ->orderBy('id')
            ->get();
    }

    /**
     * Get all active sales users
     */
    protected function getAllSalesUsers()
    {
        return User::role(['Sales Executive'])
            ->where('is_active', true)
            ->orderBy('id')
            ->get();
    }

    /**
     * Select user with lowest lead count for the given date (defaults to today)
     * In case of tie, select user with lowest ID
     */
    protected function selectUserWithLowestLeadCount($users, $date = null, $productId = null)
    {
        $date = $date ?? today();
        $userLeadCounts = [];

        foreach ($users as $user) {
            $count = $this->countAssignedLeads($user->id, $date, $productId);
            $userLeadCounts[] = [
                'user' => $user,
                'count' => $count
            ];
        }

        // Sort by count (ascending), then by user ID (ascending) for ties
        usort($userLeadCounts, function ($a, $b) {
            if ($a['count'] === $b['count']) {
                return $a['user']->id <=> $b['user']->id;
            }
            return $a['count'] <=> $b['count'];
        });

        Log::debug("User daily lead counts for assignment", [
            'date' => today()->toDateString(),
            'product_id' => $productId,
            'counts' => array_map(function ($item) {
                return [
                    'user_id' => $item['user']->id,
                    'user_name' => $item['user']->name,
                    'count' => $item['count']
                ];
            }, $userLeadCounts)
        ]);

        return $userLeadCounts[0]['user'];
    }

    /**
     * Count leads assigned to a user on a specific date (default: today)
     * This ensures load balancing resets every new day
     */
    protected function countAssignedLeads($userId, $date = null, $productId = null)
    {
        $date = $date ?? today();

        $query = Lead::where('assigned_to', $userId)
            ->whereDate('reassigned_at', $date);

        if ($productId) {
            $query->where('product_id', $productId);
        }

        return $query->count();
    }

    /**
     * Get assignment reason text based on match tier
     */
    protected function getAssignmentReason($matchTier, $extra = null)
    {
        $reasons = [
            'product' => 'Auto-assigned via load balancing (product match)',
            'primary' => 'Auto-assigned via load balancing (primary language match)',
            'secondary' => 'Auto-assigned via load balancing (secondary/other language match)',
            'no_match' => 'Auto-assigned via load balancing (no language match)',
            'null_language' => 'Auto-assigned via load balancing (no language specified)'
        ];

        return $reasons[$matchTier] ?? 'Auto-assigned via load balancing';
    }
}

