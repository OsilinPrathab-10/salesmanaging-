<?php

namespace App\Observers;

use App\Models\Lead;
use App\Models\Customer;
use Illuminate\Support\Facades\Log;

class LeadObserver
{
    /**
     * Handle the Lead "created" event.
     */
    public function created(Lead $lead): void
    {
        $convertedStatus = \App\Models\LeadStatus::where('slug', 'converted')->first();
        if ($convertedStatus && (int) $lead->lead_status_id === (int) $convertedStatus->id) {
            $this->createOrUpdateCustomer($lead);
        }
    }

    /**
     * Handle the Lead "updated" event.
     */
    public function updated(Lead $lead): void
    {
        $convertedStatus = \App\Models\LeadStatus::where('slug', 'converted')->first();
        if (!$convertedStatus) return;

        // Check if lead_status_id was changed
        if ($lead->isDirty('lead_status_id')) {
            $newStatusId = (int) $lead->lead_status_id;
            $oldStatusId = (int) $lead->getOriginal('lead_status_id');
            $convertedId = (int) $convertedStatus->id;

            // If changed TO converted
            if ($newStatusId === $convertedId) {
                $this->createOrUpdateCustomer($lead);
            } 
            // If changed FROM converted to something else
            elseif ($oldStatusId === $convertedId) {
                $customer = Customer::where('lead_id', $lead->id)->first();
                if ($customer) {
                    $customer->delete();
                    Log::info("Lead ID {$lead->id} changed status from converted, deleted user record.");
                }
            }
        }
    }

    /**
     * Handle the Lead "deleted" event.
     */
    public function deleted(Lead $lead): void
    {
        // When a lead is soft-deleted or force-deleted, remove its corresponding customer record
        $customer = Customer::where('lead_id', $lead->id)->first();
        if ($customer) {
            $customer->delete();
            Log::info("Deleted customer associated with deleted lead ID {$lead->id}.");
        }
    }

    /**
     * Handle the Lead "restored" event.
     */
    public function restored(Lead $lead): void
    {
        // If the lead was restored and it was in a converted status, recreate the customer
        $convertedStatus = \App\Models\LeadStatus::where('slug', 'converted')->first();
        if ($convertedStatus && (int) $lead->lead_status_id === (int) $convertedStatus->id) {
            $this->createOrUpdateCustomer($lead);
        }
    }

    /**
     * Create or update a customer record from a lead.
     */
    protected function createOrUpdateCustomer(Lead $lead): void
    {
        try {
            // Resolve product_id from interested_product name
            $productId = null;
            if ($lead->interested_product) {
                $product = \App\Models\Product::where('name', $lead->interested_product)->first();
                $productId = $product ? $product->id : null;
            }

            Customer::updateOrCreate(
                ['lead_id' => $lead->id],
                [
                    'product_id' => $productId,
                    'name' => $lead->full_name,
                    'phone' => $lead->phone,
                    'email' => $lead->email,
                    'city' => $lead->city,
                    'city_id' => $lead->city_id,
                    'state' => $lead->state,
                    'state_id' => $lead->state_id,
                    'country' => $lead->country,
                    'assigned_to' => $lead->assigned_to,
                    'is_active' => true,
                ]
            );

            Log::info("Lead ID {$lead->id} converted to customer.");
        } catch (\Exception $e) {
            Log::error("Failed to convert lead ID {$lead->id} to customer: " . $e->getMessage());
        }
    }
}
