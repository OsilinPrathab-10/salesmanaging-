<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessMetaLead;
use App\Services\MetaLeadAdsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class MetaWebhookController extends Controller
{
    protected $metaService;

    public function __construct(MetaLeadAdsService $metaService)
    {
        $this->metaService = $metaService;
    }

    /**
     * Verify webhook (GET request from Meta)
     * 
     * Meta sends a GET request with hub_mode, hub_verify_token, and hub_challenge
     * We must verify the token and return the challenge
     */
    public function verify(Request $request)
    {
        $mode = $request->query('hub_mode');
        $token = $request->query('hub_verify_token');
        $challenge = $request->query('hub_challenge');

        // Get verify token from config or database
        $expectedToken = config('services.meta.webhook_verify_token');

        // If we have credentials in DB, use that instead
        $credentials = \App\Models\MetaCredential::getActive();
        if ($credentials) {
            $expectedToken = $credentials->verify_token;
        }

        if ($mode === 'subscribe' && $token === $expectedToken) {
            Log::channel('meta')->error('Meta webhook verified successfully');
            return response($challenge, 200);
        }

        Log::channel('meta')->info('Meta webhook verification failed', [
            'mode' => $mode,
            'token_match' => $token === $expectedToken
        ]);

        return response('Forbidden', 403);
    }

    /**
     * Handle incoming leadgen webhook (POST request from Meta)
     * 
     * Meta sends POST requests when new leads are generated
     */
    public function handleLeadgen(Request $request)
    {
        // Verify signature for security
        $signature = $request->header('X-Hub-Signature-256');
        $payload = $request->getContent();

        // if ($signature && !$this->metaService->verifySignature($signature, $payload)) {
        //     Log::warning('Invalid webhook signature', [
        //         'signature' => $signature
        //     ]);
        //     return response('Signature verification failed', 403);
        // }

        $data = $request->all();

        Log::channel('meta')->info('Received Meta webhook', ['data' => $data]);

        // Process webhook data
        if (isset($data['entry']) && is_array($data['entry'])) {
            foreach ($data['entry'] as $entry) {
                if (isset($entry['changes']) && is_array($entry['changes'])) {
                    foreach ($entry['changes'] as $change) {
                        // Check if this is a leadgen event
                        if (isset($change['field']) && $change['field'] === 'leadgen') {
                            $this->processLeadgenChange($change);
                        }
                    }
                }
            }
        }

        // Always respond with 200 OK to acknowledge receipt
        return response()->json(['status' => 'success'], 200);
    }

    /**
     * Process a single leadgen change event
     */
    protected function processLeadgenChange(array $change)
    {
        if (!isset($change['value'])) {
            return;
        }

        $value = $change['value'];
        $leadgenId = $value['leadgen_id'] ?? null;
        $formId = $value['form_id'] ?? null;
        $pageId = $value['page_id'] ?? null;

        if (!$leadgenId) {
            Log::channel('meta')->warning('Leadgen ID missing in webhook data');
            return;
        }

        Log::channel('meta')->info('Processing leadgen event', [
            'leadgen_id' => $leadgenId,
            'form_id' => $formId,
            'page_id' => $pageId
        ]);

        // Dispatch job to process the lead asynchronously
        ProcessMetaLead::dispatch($leadgenId, $formId, $pageId);
    }
}
