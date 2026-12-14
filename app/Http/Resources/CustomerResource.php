<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CustomerResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'lead_id' => $this->lead_id,
            'product_id' => $this->product_id,
            'name' => $this->name,
            'phone' => $this->phone,
            'email' => $this->email,
            'product' => $this->product ? $this->product->name : ($this->lead->interested_product ?? 'Other'),
            'location' => [
                'city' => $this->city,
                'state' => $this->state,
                'country' => $this->country,
            ],
            'assigned_user' => $this->assignedUser ? [
                'id' => $this->assignedUser->id,
                'name' => $this->assignedUser->name,
            ] : null,
            'total_amount' => (float) ($this->total_amount ?? 0),
            'paid_amount' => (float) ($this->paid_amount ?? 0),
            'next_followup_date' => $this->next_followup_date?->format('Y-m-d'),
            'is_active' => $this->is_active,
            'converted_at' => $this->created_at->format('Y-m-d H:i:s'),
        ];
    }
}
