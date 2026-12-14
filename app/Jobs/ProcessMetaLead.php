<?php

namespace App\Jobs;

use App\Models\Campaign;
use App\Models\Lead;
use App\Services\MetaLeadAdsService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class ProcessMetaLead implements ShouldQueue
{
    use Queueable;

    protected $leadgenId;
    protected $formId;
    protected $pageId;

    /**
     * Create a new job instance.
     */
    public function __construct(string $leadgenId, ?string $formId = null, ?string $pageId = null)
    {
        $this->leadgenId = $leadgenId;
        $this->formId = $formId;
        $this->pageId = $pageId;
    }

    /**
     * Execute the job.
     */
    public function handle(MetaLeadAdsService $metaService): void
    {
        Log::channel('meta')->info('Processing Meta lead', [
            'leadgen_id' => $this->leadgenId,
            'form_id' => $this->formId
        ]);

        // Fetch full lead data from Meta API
        $metaLead = $metaService->fetchLead($this->leadgenId);

        if (!$metaLead) {
            Log::channel('meta')->error('Failed to fetch lead data from Meta', [
                'leadgen_id' => $this->leadgenId
            ]);
            return;
        }

        // Ensure form_id is present for fallback lookup if Meta API omitted it
        if (empty($metaLead['form_id']) && $this->formId) {
            $metaLead['form_id'] = $this->formId;
        }

        // Find associated campaign by Meta campaign ID or fallback to ad_id
        $metaCampaignId = $metaLead['ad_id'] ?? null;
        Log::channel('meta')->info('Looking up campaign for Meta lead', [
            'leadgen_id' => $this->leadgenId,
            'meta_campaign_id' => $metaCampaignId,
            'ad_id' => $metaLead['ad_id'] ?? null
        ]);
        $campaign = $metaService->findCampaignByFormId($metaCampaignId, $metaLead);

        // Create or update the lead
        $lead = $metaService->createOrUpdateLead($metaLead, $campaign);

        if ($lead) {
            Log::channel('meta')->info('Meta lead processed successfully', [
                'lead_id' => $lead->id,
                'leadgen_id' => $lead->facebook_leadgen_id,
                'campaign_id' => $campaign?->id,
                'team_id' => $lead->team_id,
                'is_outsource' => $lead->is_outsource,
            ]);

            // Increment campaign lead count if associated
            if ($campaign && $lead->wasRecentlyCreated) {
                $campaign->increment('total_leads');
            }
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        Log::channel('meta')->error('Failed to process Meta lead', [
            'leadgen_id' => $this->leadgenId,
            'error' => $exception->getMessage(),
            'trace' => $exception->getTraceAsString()
        ]);
    }
}
